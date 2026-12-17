<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Filament\Components\StripePaymentSummaryField;
use Filament\Forms\Components\Field;

final readonly class StripePaymentComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Field
    {
        $settings = StripePaymentSettingsData::from($field->settings->additional ?? []);
        $amount = min(max(0, $settings->amount), 99999999);

        return StripePaymentSummaryField::make($field->code)
            ->label($field->label)
            ->description($settings->description ?: 'Payment')
            ->formattedAmount(function (StripePaymentSummaryField $component) use ($amount): string {
                $form = $component->getLivewire()->formRecord ?? null;

                if (! $form instanceof Form) {
                    return (string) $amount;
                }

                $currency = StripePaymentSettingsData::defaultCurrencyFor($form->id);

                if ($currency === '') {
                    return (string) $amount;
                }

                return StripePaymentSettingsData::from([
                    'amount' => $amount,
                    'currency' => $currency,
                ])->localizedAmount();
            })
            ->dehydrated(false);
    }
}
