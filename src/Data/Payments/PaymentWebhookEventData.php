<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data\Payments;

use FilaForms\Integrations\Integrations\Payments\Enums\PaymentEventType;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class PaymentWebhookEventData extends Data
{
    public function __construct(
        public PaymentEventType $eventType,

        /** Provider's event ID */
        public string $eventId,

        /** Checkout session ID */
        public string $sessionId,

        public PaymentStatus $status,

        /** Amount in smallest currency unit */
        public int $amount,

        /** ISO 4217 currency code */
        public string $currency,

        /** Provider's payment intent/transaction ID */
        public ?string $paymentIntentId = null,

        /** Customer ID in provider's system */
        public ?string $customerId = null,

        /** Customer email */
        public ?string $customerEmail = null,

        /** Error message if payment failed */
        public ?string $errorMessage = null,

        /**
         * Additional provider-specific data
         *
         * @var array<string, mixed>
         */
        public array $providerData = [],
    ) {}
}
