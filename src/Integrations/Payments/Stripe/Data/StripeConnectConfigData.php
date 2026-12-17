<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class StripeConnectConfigData extends Data
{
    public function __construct(
        public ?string $stripeAccountId = null,
        public string $stripeAccountName = '',
        public string $stripeAccountEmail = '',
        public string $defaultCurrency = '',
        public bool $isConnected = false,
        public bool $detailsSubmitted = false,
        public bool $chargesEnabled = false,
    ) {}
}
