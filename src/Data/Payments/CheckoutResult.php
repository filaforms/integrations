<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data\Payments;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CheckoutResult extends Data
{
    public function __construct(
        public string $sessionId,

        /** URL to redirect user to for payment, null for embedded flows */
        public ?string $checkoutUrl,

        /** Current status: pending, complete, expired, cancelled */
        public string $status,

        /** Amount in smallest currency unit */
        public int $amount,

        /** ISO 4217 currency code */
        public string $currency,

        /** Client secret for embedded JS checkout flows */
        public ?string $clientSecret = null,

        /** Provider's payment intent/transaction ID */
        public ?string $paymentIntentId = null,

        /** Customer ID in provider's system */
        public ?string $customerId = null,

        /** @var array<string, mixed> */
        public array $providerData = [],
    ) {}
}
