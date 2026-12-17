<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Integrations\Data\Payments\PaymentWebhookEventData;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentEventType;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use Stripe\Event;

class StripeWebhookEventParser
{
    /** @param array<string, mixed> $headers */
    public function parse(string $payload, array $headers): PaymentWebhookEventData
    {
        $event = json_decode($payload, true);
        $eventObject = Event::constructFrom($event);

        $session = $eventObject->data->object;
        $connectedAccountId = $headers['stripe-account'][0] ?? null;

        return new PaymentWebhookEventData(
            eventType: $this->mapEventType($eventObject->type),
            eventId: $eventObject->id,
            sessionId: $session->id ?? '',
            status: $this->mapPaymentStatus($eventObject->type),
            amount: $session->amount_total ?? 0,
            currency: $session->currency ?? 'usd',
            paymentIntentId: $session->payment_intent ?? null,
            customerId: $session->customer ?? null,
            customerEmail: $session->customer_email ?? $session->customer_details->email ?? null,
            errorMessage: $this->extractErrorMessage($session),
            providerData: [
                'stripe_event_type' => $eventObject->type,
                'payment_status' => $session->payment_status ?? null,
                'mode' => $session->mode ?? null,
                'connected_account' => $connectedAccountId,
            ]
        );
    }

    protected function mapPaymentStatus(string $eventType): PaymentStatus
    {
        return match (true) {
            str_contains($eventType, 'checkout.session.completed') => PaymentStatus::SUCCEEDED,
            str_contains($eventType, 'refunded') => PaymentStatus::REFUNDED,
            str_contains($eventType, 'failed'), str_contains($eventType, 'expired') => PaymentStatus::FAILED,
            default => PaymentStatus::PENDING,
        };
    }

    protected function mapEventType(string $stripeEventType): PaymentEventType
    {
        return match (true) {
            str_contains($stripeEventType, 'checkout.session.completed') => PaymentEventType::SUCCEEDED,
            str_contains($stripeEventType, 'checkout.session.expired') => PaymentEventType::FAILED,
            str_contains($stripeEventType, 'charge.refunded') => PaymentEventType::REFUNDED,
            str_contains($stripeEventType, 'payment_intent.payment_failed') => PaymentEventType::FAILED,
            default => PaymentEventType::UNKNOWN,
        };
    }

    protected function extractErrorMessage(object $session): ?string
    {
        if (isset($session->last_payment_error)) {
            return $session->last_payment_error->message ?? 'Payment failed';
        }

        return null;
    }
}
