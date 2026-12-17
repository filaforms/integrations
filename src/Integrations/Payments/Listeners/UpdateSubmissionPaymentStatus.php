<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Listeners;

use FilaForms\Integrations\Integrations\Payments\Enums\PaymentEventType;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Events\PaymentWebhookReceived;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;

class UpdateSubmissionPaymentStatus
{
    public function handle(PaymentWebhookReceived $event): void
    {
        $data = $event->event;

        if ($data->sessionId === '' || $data->sessionId === '0') {
            return;
        }

        $payment = Payment::where('provider_session_id', $data->sessionId)->first();

        if (! $payment) {
            return;
        }

        $status = match ($data->eventType) {
            PaymentEventType::SUCCEEDED => PaymentStatus::SUCCEEDED,
            PaymentEventType::FAILED => PaymentStatus::FAILED,
            PaymentEventType::REFUNDED => PaymentStatus::REFUNDED,
            default => null,
        };

        if ($status !== null) {
            $payment->update(['status' => $status]);
        }
    }
}
