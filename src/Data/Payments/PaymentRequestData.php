<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data\Payments;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class PaymentRequestData extends Data
{
    public function __construct(
        /** Amount in smallest currency unit (e.g., cents) */
        public int $amount,

        /** ISO 4217 currency code */
        public string $currency,

        /** Item description shown to customer */
        public string $description,

        /** URL to redirect after successful payment */
        public string $successUrl,

        /** URL to redirect after cancelled payment */
        public string $cancelUrl,

        /** Customer email (if known) */
        public ?string $customerEmail = null,

        /**
         * Additional metadata to attach to the payment
         *
         * @var array<string, mixed>
         */
        public array $metadata = [],
    ) {}
}
