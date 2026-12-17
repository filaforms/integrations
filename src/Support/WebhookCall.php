<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Support;

use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Integrations\Webhook\WebhookIntegration;
use FilaForms\Integrations\Jobs\ProcessIntegrationJob;
use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Foundation\Bus\PendingDispatch;

/**
 * Fluent API builder for dispatching webhook calls
 *
 * @example
 * WebhookCall::create()
 *     ->url('https://example.com/webhook')
 *     ->payload(['order_id' => 123])
 *     ->useSecret('whsec_secret')
 *     ->dispatch();
 */
class WebhookCall
{
    protected string $url;

    protected array $payload = [];

    protected array $headers = [];

    protected array $meta = [];

    protected array $tags = [];

    protected ?string $secret = null;

    protected string $httpMethod = 'POST';

    protected int $timeout = 30;

    protected bool $verifySsl = true;

    protected bool $signWebhook = true;

    public static function create(): self
    {
        return new self;
    }

    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function payload(array $payload): self
    {
        $this->payload = $payload;

        return $this;
    }

    public function useSecret(string $secret): self
    {
        $this->secret = $secret;

        return $this;
    }

    public function doNotSign(): self
    {
        $this->signWebhook = false;

        return $this;
    }

    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);

        return $this;
    }

    public function meta(array $meta): self
    {
        $this->meta = $meta;

        return $this;
    }

    public function withTags(array $tags): self
    {
        $this->tags = $tags;

        return $this;
    }

    public function useHttpMethod(string $method): self
    {
        $this->httpMethod = strtoupper($method);

        return $this;
    }

    public function timeoutInSeconds(int $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    public function verifySsl(bool $verify = true): self
    {
        $this->verifySsl = $verify;

        return $this;
    }

    public function doNotVerifySsl(): self
    {
        return $this->verifySsl(false);
    }

    public function dispatch(): PendingDispatch
    {
        return ProcessIntegrationJob::dispatch(
            $this->createIntegration(),
            $this->createEventData(),
            null,
        );
    }

    public function dispatchSync(): void
    {
        ProcessIntegrationJob::dispatchSync(
            $this->createIntegration(),
            $this->createEventData(),
            null,
        );
    }

    public function dispatchIf(bool|callable $condition): ?PendingDispatch
    {
        return value($condition) ? $this->dispatch() : null;
    }

    public function dispatchUnless(bool|callable $condition): ?PendingDispatch
    {
        return value($condition) ? null : $this->dispatch();
    }

    protected function createIntegration(): FormIntegration
    {
        $integration = new FormIntegration;
        $integration->integration_key = WebhookIntegration::KEY;
        $integration->is_active = true;
        $integration->name = 'Ad-hoc webhook call';
        $integration->events = [IntegrationEvent::SUBMISSION_CREATED->value];

        $integration->config = [
            'url' => $this->url,
            'method' => $this->httpMethod,
            'secret' => $this->secret,
            'headers' => $this->headers,
            'timeout' => $this->timeout,
            'verify_ssl' => $this->verifySsl,
            'sign_requests' => $this->signWebhook,
            'content_type' => 'application/json',
        ];

        return $integration;
    }

    protected function createEventData(): IntegrationEventData
    {
        return new IntegrationEventData(
            type: IntegrationEvent::SUBMISSION_CREATED,
            timestamp: now()->toIso8601String(),
            formId: 'webhook-call',
            formName: 'Ad-hoc Webhook Call',
            formKey: null,
            data: $this->payload,
            metadata: $this->meta,
        );
    }
}
