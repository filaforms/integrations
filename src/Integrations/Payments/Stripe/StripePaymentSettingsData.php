<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Support\Number;
use Spatie\LaravelData\Data;

class StripePaymentSettingsData extends Data
{
    public const INTEGRATION_KEY = StripeIntegration::KEY;

    private const ZERO_DECIMAL_CURRENCIES = ['JPY', 'KRW', 'BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'KMF', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    public function __construct(
        public int $amount = 0,
        public string $currency = '',
        public string $description = '',
    ) {}

    public function formattedAmount(): string
    {
        if (self::isZeroDecimalCurrency($this->currency)) {
            return (string) $this->amount;
        }

        return number_format($this->amount / 100, 2, '.', '');
    }

    public function localizedAmount(): string
    {
        $value = self::isZeroDecimalCurrency($this->currency)
            ? $this->amount
            : $this->amount / 100;

        return Number::currency($value, strtoupper($this->currency));
    }

    public static function defaultCurrencyFor(string $formId): string
    {
        return FormIntegration::activeConfigFor($formId, self::INTEGRATION_KEY)['default_currency'] ?? '';
    }

    public static function isZeroDecimalCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), self::ZERO_DECIMAL_CURRENCIES, true);
    }
}
