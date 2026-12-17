<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Jobs;

use Exception;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\DeliveryStatus;
use FilaForms\Integrations\Events\WebhookDispatching;
use FilaForms\Integrations\Events\WebhookFailed;
use FilaForms\Integrations\Events\WebhookFinallyFailed;
use FilaForms\Integrations\Events\WebhookSucceeded;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationDelivery;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Harris21\Fuse\Middleware\CircuitBreakerMiddleware;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Processes integration deliveries with Standard Webhooks retry policy
 *
 * Retry schedule:
 * Attempt 1: Immediate, 2: 5s, 3: 5min, 4: 30min, 5: 2h, 6: 5h, 7: 10h, 8: 10h
 * Total: ~27.5 hours
 */
class ProcessIntegrationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 8;

    /** @var array<int> */
    public array $backoff = [5, 300, 1800, 7200, 18000, 36000, 36000];

    public int $timeout = 60;

    private ?IntegrationDelivery $delivery = null;

    /** @return array<CircuitBreakerMiddleware> */
    public function middleware(): array
    {
        return [
            new CircuitBreakerMiddleware("integration:{$this->integration->id}"),
        ];
    }

    public function __construct(
        public FormIntegration $integration,
        public IntegrationEventData $eventData,
        public ?FormSubmission $submission = null,
    ) {}

    public function handle(IntegrationRegistry $registry): void
    {
        $this->integration->loadMissing('connection');

        $currentAttempt = $this->attempts();
        $handler = $registry->get($this->integration->integration_key);

        if (! $handler instanceof IntegrationInterface) {
            Log::error('Unknown integration type', [
                'integration_key' => $this->integration->integration_key,
                'integration_id' => $this->integration->id,
            ]);
            $this->fail(new Exception('Unknown integration: '.$this->integration->integration_key));

            return;
        }

        $this->delivery = $this->getOrCreateDelivery();
        $this->delivery->markProcessing();

        $payload = $this->eventData->toWebhookPayload();
        $this->delivery->update(['request_payload' => $payload]);

        WebhookDispatching::dispatch(
            $this->integration,
            $payload,
            $this->integration->config['headers'] ?? [],
            $this->eventData->metadata ?? [],
            $this->eventData->tags ?? [],
        );

        try {
            $result = $handler->handle($this->eventData, $this->integration);

            if ($result->success) {
                $this->delivery->markSuccess(
                    responseStatus: $result->statusCode ?? 200,
                    responseBody: $result->getResponseBodyAsString(),
                    responseHeaders: $result->headers,
                );

                $this->integration->connection?->touchLastUsed();

                WebhookSucceeded::dispatch($this->integration, $this->delivery, $result, $currentAttempt);

                return;
            }

            $this->handleFailure($result->error ?? 'Unknown error', $result);
            WebhookFailed::dispatch($this->integration, $this->delivery, $result, $currentAttempt);
        } catch (Exception $exception) {
            $this->handleFailure($exception->getMessage());

            throw $exception;
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        $currentAttempt = $this->attempts();

        if ($this->delivery instanceof IntegrationDelivery) {
            $this->delivery->markFailed(
                errorMessage: $exception?->getMessage() ?? 'Job failed',
                errorCode: 'JOB_FAILED',
            );

            $result = IntegrationResultData::failure(
                error: $exception?->getMessage() ?? 'Job failed',
                errorCode: 'JOB_FAILED',
            );

            WebhookFinallyFailed::dispatch($this->integration, $this->delivery, $result, $currentAttempt);
        }

        Log::error('Integration delivery failed permanently', [
            'integration_id' => $this->integration->id,
            'integration_key' => $this->integration->integration_key,
            'event_type' => $this->eventData->type->value,
            'error' => $exception?->getMessage(),
        ]);
    }

    private function getOrCreateDelivery(): IntegrationDelivery
    {
        $currentAttempt = $this->attempts();

        if ($this->delivery instanceof IntegrationDelivery) {
            return $this->delivery;
        }

        if ($currentAttempt <= 1) {
            return IntegrationDelivery::create([
                'form_integration_id' => $this->integration->id,
                'submission_id' => $this->submission?->id,
                'event_type' => $this->eventData->type->value,
                'status' => DeliveryStatus::PENDING->value,
                'max_attempts' => $this->tries,
            ]);
        }

        return IntegrationDelivery::query()
            ->where('form_integration_id', $this->integration->id)
            ->where('submission_id', $this->submission?->id)
            ->where('event_type', $this->eventData->type->value)
            ->latest('created_at')
            ->firstOrFail();
    }

    private function handleFailure(string $errorMessage, ?IntegrationResultData $result = null): void
    {
        $attempt = $this->attempts();
        $canRetry = $attempt < $this->tries;

        $nextRetryAt = null;
        if ($canRetry && isset($this->backoff[$attempt - 1])) {
            $nextRetryAt = now()->addSeconds($this->backoff[$attempt - 1]);
        }

        $this->delivery?->markFailed(
            errorMessage: $errorMessage,
            errorCode: $result?->errorCode,
            responseStatus: $result?->statusCode,
            responseBody: $result?->getResponseBodyAsString(),
            nextRetryAt: $nextRetryAt,
        );

        if ($result?->shouldDisableEndpoint()) {
            $this->integration->update(['is_active' => false]);

            Log::warning('Integration endpoint disabled (410 Gone)', [
                'integration_id' => $this->integration->id,
            ]);

            $this->fail(new Exception('Endpoint returned 410 Gone - integration disabled'));
        }
    }

    /** @return array<string> */
    public function tags(): array
    {
        return [
            'integration:'.$this->integration->integration_key,
            'form:'.$this->integration->form_id,
            'event:'.$this->eventData->type->value,
        ];
    }
}
