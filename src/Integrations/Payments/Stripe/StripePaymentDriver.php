<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Data\Payments\CheckoutResult;
use FilaForms\Integrations\Data\Payments\PaymentRequestData;
use FilaForms\Integrations\Data\Payments\PaymentWebhookEventData;
use FilaForms\Integrations\Integrations\Payments\AbstractPaymentDriver;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use FilaForms\Integrations\Integrations\Payments\Stripe\Data\StripeConnectConfigData;
use FilaForms\Integrations\Integrations\Payments\WebhookRouteDefinition;
use FilaForms\Integrations\Models\FormIntegration;

class StripePaymentDriver extends AbstractPaymentDriver
{
    public const KEY = 'stripe';

    public function getKey(): string
    {
        return static::KEY;
    }

    public function getName(): string
    {
        return 'Stripe';
    }

    public function createCheckout(
        FormSubmission $submission,
        PaymentRequestData $request,
    ): CheckoutResult {
        $config = $this->resolveStripeConfig($submission->form_id);

        return app(StripeCheckoutService::class)->createSession(
            $submission->form,
            $submission,
            $request,
            $config->stripeAccountId ?? '',
        );
    }

    public function retrieveSession(string $sessionId): CheckoutResult
    {
        $payment = Payment::where('provider_session_id', $sessionId)->first();

        $connectedAccountId = $payment?->provider_metadata['connected_account']
            ?? $this->resolveConnectedAccountId($payment);

        return app(StripeCheckoutService::class)->retrieveSession($sessionId, $connectedAccountId);
    }

    public function verifyWebhookSignature(
        string $payload,
        string $signature,
        array $headers,
    ): bool {
        return app(StripeWebhookVerifier::class)->verify($payload, $signature, $headers);
    }

    public function parseWebhookEvent(
        string $payload,
        array $headers,
    ): PaymentWebhookEventData {
        return app(StripeWebhookEventParser::class)->parse($payload, $headers);
    }

    public function getFieldTypeClass(): string
    {
        return StripePaymentFieldType::class;
    }

    /** @return array<string, class-string> */
    public function getLivewireComponents(): array
    {
        return [
            'filaforms-integrations.stripe-embedded-checkout' => StripeEmbeddedCheckout::class,
        ];
    }

    public function getWebhookRoute(): WebhookRouteDefinition
    {
        return new WebhookRouteDefinition(
            path: 'stripe',
            controller: StripeWebhookController::class,
        );
    }

    protected function resolveConnectedAccountId(?Payment $payment): string
    {
        if (! $payment instanceof Payment) {
            return '';
        }

        $submission = $payment->submission;

        if (! $submission) {
            return '';
        }

        return $this->resolveStripeConfig($submission->form_id)->stripeAccountId ?? '';
    }

    private function resolveStripeConfig(string $formId): StripeConnectConfigData
    {
        $integration = FormIntegration::query()
            ->where('form_id', $formId)
            ->ofType(StripeIntegration::KEY)
            ->active()
            ->first();

        if (! $integration instanceof FormIntegration) {
            return StripeConnectConfigData::from([]);
        }

        return StripeIntegration::resolveConfig($integration);
    }
}
