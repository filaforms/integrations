<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Jobs;

use Exception;
use FilaForms\Integrations\Enums\DeliveryStatus;
use FilaForms\Integrations\Integrations\Webhook\WebhookUrlValidator;
use FilaForms\Integrations\Models\IntegrationDelivery;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProcessWebhookDeliveryJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    /** @var array<int> Backoff in seconds: 30s, 2min, 10min, 30min */
    public array $backoff = [30, 120, 600, 1800];

    public int $timeout = 30;

    private ?IntegrationDelivery $delivery = null;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public WebhookSubscription $subscription,
        public array $payload,
    ) {}

    public function handle(): void
    {
        $this->delivery = $this->getOrCreateDelivery();
        $this->delivery->markProcessing();
        $this->delivery->update(['request_payload' => $this->payload]);

        $urlError = app(WebhookUrlValidator::class)->validate($this->subscription->target_url)['error'];

        if ($urlError !== null) {
            $this->delivery->markFailed(errorMessage: $urlError, errorCode: 'INVALID_URL');

            return;
        }

        try {
            $response = Http::timeout(30)
                ->withoutRedirecting()
                ->post($this->subscription->target_url, $this->payload);

            if ($response->successful()) {
                $this->delivery->markSuccess(
                    responseStatus: $response->status(),
                    responseBody: $response->body(),
                );

                return;
            }

            $this->handleFailure(
                "HTTP {$response->status()}: ".Str::limit($response->body(), IntegrationDelivery::BODY_LIMIT),
                $response->status(),
                $response->body(),
            );

            throw new Exception("Webhook delivery failed with HTTP {$response->status()}");
        } catch (Exception $exception) {
            if (! $this->delivery->status->isTerminal() && $this->delivery->status !== DeliveryStatus::RETRYING) {
                $this->handleFailure($exception->getMessage());
            }

            throw $exception;
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        if ($this->delivery instanceof IntegrationDelivery) {
            $this->delivery->markFailed(
                errorMessage: $exception?->getMessage() ?? 'Job failed permanently',
                errorCode: 'MAX_RETRIES_EXCEEDED',
            );
        }

        Log::error('Webhook delivery failed permanently', [
            'subscription_id' => $this->subscription->id,
            'platform' => $this->subscription->platform?->value,
            'target_url' => $this->subscription->target_url,
            'error' => $exception?->getMessage(),
        ]);
    }

    private function getOrCreateDelivery(): IntegrationDelivery
    {
        if ($this->delivery instanceof IntegrationDelivery) {
            return $this->delivery;
        }

        $attempt = max(1, $this->attempts());

        if ($attempt <= 1) {
            return IntegrationDelivery::create([
                'webhook_subscription_id' => $this->subscription->id,
                'submission_id' => $this->payload['id'] ?? null,
                'event_type' => $this->subscription->event,
                'status' => DeliveryStatus::PENDING->value,
                'max_attempts' => $this->tries,
            ]);
        }

        return IntegrationDelivery::query()
            ->where('webhook_subscription_id', $this->subscription->id)
            ->where('submission_id', $this->payload['id'] ?? null)
            ->where('event_type', $this->subscription->event)
            ->latest('created_at')
            ->firstOrFail();
    }

    private function handleFailure(
        string $errorMessage,
        ?int $responseStatus = null,
        ?string $responseBody = null,
    ): void {
        $attempt = max(1, $this->attempts());
        $canRetry = $attempt < $this->tries;

        $nextRetryAt = null;
        if ($canRetry && isset($this->backoff[$attempt - 1])) {
            $nextRetryAt = now()->addSeconds($this->backoff[$attempt - 1]);
        }

        $this->delivery?->markFailed(
            errorMessage: $errorMessage,
            responseStatus: $responseStatus,
            responseBody: $responseBody,
            nextRetryAt: $nextRetryAt,
        );
    }

    /** @return array<string> */
    public function tags(): array
    {
        return [
            'webhook-delivery',
            'subscription:'.$this->subscription->id,
            'platform:'.($this->subscription->platform !== null ? $this->subscription->platform->value : 'generic'),
        ];
    }
}
