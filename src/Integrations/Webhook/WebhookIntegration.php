<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook;

use Exception;
use FilaForms\Core\Models\Form as CoreForm;
use FilaForms\Integrations\Concerns\HasFieldSelection;
use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Enums\WebhookHttpMethod;
use FilaForms\Integrations\Integrations\Webhook\Data\WebhookConfigData;
use FilaForms\Integrations\Integrations\Webhook\Filament\WebhookStatusField;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Models\IntegrationDelivery;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Standard Webhooks compliant HTTP webhook integration
 *
 * Sends form data to any HTTP endpoint with HMAC-SHA256 signature verification.
 *
 * @see https://github.com/standard-webhooks/standard-webhooks
 */
class WebhookIntegration implements IntegrationInterface
{
    use HasFieldSelection;

    public function __construct(
        private StandardWebhooksSigner $signer,
        private WebhookUrlValidator $urlValidator,
    ) {}

    public const KEY = 'webhook';

    public function getKey(): string
    {
        return static::KEY;
    }

    public function getName(): string
    {
        return 'Webhook';
    }

    public function getDescription(): string
    {
        return 'Send form data to any HTTP endpoint with signature verification';
    }

    public function getIcon(): string
    {
        return 'int-webhook';
    }

    public function getCategory(): IntegrationCategory
    {
        return IntegrationCategory::WEBHOOK;
    }

    /**
     * @return array<IntegrationEvent>
     */
    public function getSupportedEvents(): array
    {
        return IntegrationEvent::webhookEvents();
    }

    /**
     * @return array<Component>
     */
    public function getConfigSchema(array $context = []): array
    {
        $form = null;
        if (isset($context['form_id'])) {
            $form = CoreForm::find($context['form_id']);
        }

        $integrationId = $context['integration_id'] ?? null;
        $formId = $context['form_id'] ?? null;

        $schema = [];

        $schema[] = TextInput::make('url')
            ->label('Webhook URL')
            ->url()
            ->required()
            ->placeholder('https://hooks.example.com/webhook')
            ->rules(['required', 'url', 'max:2048'])
            ->live(onBlur: true)
            ->columnSpanFull();

        $schema[] = WebhookStatusField::make('webhook_status')
            ->hiddenLabel()
            ->integrationId($integrationId)
            ->formId($formId)
            ->visible(fn (Get $get): bool => filled($get('url')))
            ->columnSpanFull();

        $schema[] = Fieldset::make('Field Mapping')
            ->schema($this->getFieldMappingSchema($form));

        $schema[] = Section::make('Advanced Settings')
            ->collapsible()
            ->collapsed()
            ->schema([
                Select::make('method')
                    ->label('HTTP Method')
                    ->options(WebhookHttpMethod::options())
                    ->default(WebhookHttpMethod::POST->value)
                    ->required(),

                Toggle::make('sign_requests')
                    ->label('Sign Requests')
                    ->helperText('Adds a cryptographic signature so your endpoint can verify requests are from FilaForms')
                    ->default(true)
                    ->live(),

                TextInput::make('secret')
                    ->label('Webhook Secret')
                    ->password()
                    ->revealable()
                    ->helperText('Used to sign requests. Auto-generated if left empty.')
                    ->dehydrateStateUsing(fn (?string $state): string => $state ?: $this->signer->generateSecret())
                    ->visible(fn (Get $get): bool => (bool) $get('sign_requests')),

                Toggle::make('verify_ssl')
                    ->label('Verify SSL')
                    ->helperText('Disable only for testing with self-signed certificates')
                    ->default(true),
            ]);

        return $schema;
    }

    /**
     * @return array<Component>
     */
    private function getFieldMappingSchema(?CoreForm $form): array
    {
        return $this->buildFieldSelectionSchema($form, 'Choose which form fields to include in the webhook payload');
    }

    public function getDefaultConfig(): array
    {
        return [];
    }

    public function disconnect(FormIntegration $integration): void
    {
        $integration->update(['config' => []]);
    }

    public function revokeConnection(IntegrationConnection $connection): void {}

    public function requiresConnection(): bool
    {
        return false;
    }

    public function requiresOAuth(): bool
    {
        return false;
    }

    public function getOAuthConfig(): ?array
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function validateConfig(array $config): bool
    {
        $url = $config['url'] ?? '';

        if (empty($url)) {
            return false;
        }

        return $this->urlValidator->isValid($url);
    }

    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData
    {
        $config = WebhookConfigData::from($integration->config);
        $startTime = microtime(true);

        // Validate URL before making request
        $urlValidation = $this->urlValidator->validate($config->url);
        if (! $urlValidation['valid']) {
            return IntegrationResultData::failure(
                error: $urlValidation['error'] ?? 'Invalid webhook URL',
                errorCode: 'INVALID_URL',
            );
        }

        // Build payload based on format preference
        $payload = $this->buildPayload($event, $config);
        $payloadJson = json_encode($payload);
        $headers = $this->buildHeaders($payloadJson, $config);

        try {
            // Build Guzzle options for HTTP client
            $httpOptions = [
                'timeout' => $config->timeout,
                'verify' => $config->verifySsl,
            ];

            $response = Http::withOptions($httpOptions)
                ->withoutRedirecting()
                ->withHeaders($headers)
                ->{strtolower($config->method->value)}($config->url, $payload);

            $duration = $this->calculateDuration($startTime);

            if ($response->successful()) {
                return IntegrationResultData::success(
                    statusCode: $response->status(),
                    response: $response->json() ?? $response->body(),
                    headers: $response->headers(),
                    duration: $duration,
                );
            }

            $body = Str::limit($response->body(), IntegrationDelivery::BODY_LIMIT);

            return IntegrationResultData::failure(
                error: sprintf('HTTP %s: ', $response->status()).$body,
                errorCode: 'HTTP_ERROR',
                statusCode: $response->status(),
                response: $body,
                duration: $duration,
            );
        } catch (ConnectionException $e) {
            $duration = $this->calculateDuration($startTime);

            return IntegrationResultData::failure(
                error: 'Connection failed: '.$e->getMessage(),
                errorCode: 'CONNECTION_ERROR',
                duration: $duration,
            );
        } catch (Exception $e) {
            $duration = $this->calculateDuration($startTime);

            return IntegrationResultData::failure(
                error: $e->getMessage(),
                errorCode: 'UNKNOWN_ERROR',
                duration: $duration,
            );
        }
    }

    public function test(FormIntegration $integration): IntegrationResultData
    {
        $testEvent = new IntegrationEventData(
            type: IntegrationEvent::SUBMISSION_CREATED,
            timestamp: now()->toIso8601String(),
            formId: $integration->form_id,
            formName: $integration->form->name ?? 'Test Form',
            formKey: $integration->form->slug ?? null,
            data: [
                'test' => true,
                'message' => 'This is a test webhook from FilaForms',
            ],
            metadata: [
                'ip' => '127.0.0.1',
                'user_agent' => 'FilaForms Test',
                'referrer' => null,
                'submitted_at' => now()->toIso8601String(),
            ],
            submissionId: 'test_'.uniqid(),
        );

        return $this->handle($testEvent, $integration);
    }

    /**
     * Build payload based on configured format, filtering to selected fields
     *
     * @return array<string, mixed>
     */
    private function buildPayload(IntegrationEventData $event, WebhookConfigData $config): array
    {
        $payload = $event->toWebhookPayload(
            includeSubmissionId: $config->shouldIncludeSubmissionId(),
            includeSubmittedAt: $config->shouldIncludeSubmittedAt(),
        );

        if (! $config->shouldIncludeAllFields()) {
            $allFields = $payload['data']['submission']['fields'] ?? [];
            $payload['data']['submission']['fields'] = array_intersect_key(
                $allFields,
                array_flip($config->selectedFields),
            );
        }

        return $payload;
    }

    /**
     * Build headers for the webhook request
     *
     * @return array<string, string>
     */
    private function buildHeaders(string $payloadJson, WebhookConfigData $config): array
    {
        $headers = [
            'Content-Type' => $config->contentType,
            'User-Agent' => config('filaforms.integrations.webhooks.user_agent', 'FilaForms/1.0'),
            'Accept' => 'application/json',
        ];

        // Add custom headers
        foreach ($config->headers as $name => $value) {
            $headers[$name] = $value;
        }

        // Add Standard Webhooks signature headers if signing is enabled
        if ($config->signRequests && $config->secret) {
            $messageId = $this->signer->generateMessageId();
            $timestamp = time();

            $headers['webhook-id'] = $messageId;
            $headers['webhook-timestamp'] = (string) $timestamp;
            $headers['webhook-signature'] = $this->signer->sign(
                $messageId,
                $timestamp,
                $payloadJson,
                $config->secret
            );
        }

        return $headers;
    }

    public function getInstanceSummary(FormIntegration $integration): ?string
    {
        $url = $integration->config['url'] ?? null;

        return $url ? e($url) : null;
    }

    public function canProcessForm(CoreForm $form): bool
    {
        return true;
    }

    /**
     * Calculate duration in milliseconds from start time
     */
    private function calculateDuration(float $startTime): int
    {
        return (int) ((microtime(true) - $startTime) * 1000);
    }
}
