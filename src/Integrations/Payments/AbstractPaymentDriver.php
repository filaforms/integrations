<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments;

use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Data\Payments\CheckoutResult;
use FilaForms\Integrations\Data\Payments\PaymentRequestData;
use FilaForms\Integrations\Data\Payments\PaymentWebhookEventData;

abstract class AbstractPaymentDriver
{
    /** @var array<string, mixed> */
    protected array $config = [];

    /** @param array<string, mixed> $config */
    public function setConfig(array $config): static
    {
        $this->config = $config;

        return $this;
    }

    abstract public function getKey(): string;

    abstract public function getName(): string;

    abstract public function createCheckout(
        FormSubmission $submission,
        PaymentRequestData $request,
    ): CheckoutResult;

    abstract public function retrieveSession(string $sessionId): CheckoutResult;

    /** @param array<string, mixed> $headers */
    abstract public function verifyWebhookSignature(
        string $payload,
        string $signature,
        array $headers,
    ): bool;

    /** @param array<string, mixed> $headers */
    abstract public function parseWebhookEvent(
        string $payload,
        array $headers,
    ): PaymentWebhookEventData;

    abstract public function getFieldTypeClass(): string;

    /** @return array<string, class-string> */
    abstract public function getLivewireComponents(): array;

    abstract public function getWebhookRoute(): ?WebhookRouteDefinition;
}
