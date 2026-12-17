<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Tables\Columns\TextColumn;

class StripePaymentFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::string()
            ->key('stripe_payment')
            ->exclusiveGroup('payment')
            ->label('Stripe Payment')
            ->icon('heroicon-o-credit-card')
            ->searchable(false)
            ->sortable(false)
            ->filterable(false)
            ->eagerLoad(['payment'])
            ->formComponent(StripePaymentComponent::class)
            ->tableColumn(fn (FormFieldData $field): TextColumn => $this->buildTableColumn($field))
            ->infolistEntry(fn (FormFieldData $field): TextEntry => $this->buildInfolistEntry($field))
            ->priority(900)
            ->postSubmissionComponent('filaforms-integrations.stripe-embedded-checkout')
            ->scripts(['https://js.stripe.com/v3/'])
            ->withSettings(StripePaymentSettingsData::class, function (): array {
                return [
                    TextInput::make('settings.additional.amount')
                        ->label('Amount')
                        ->helperText('Currency is configured in your Stripe integration settings.')
                        ->numeric()
                        ->required()
                        ->minValue(0.50)
                        ->maxValue(999999.99)
                        ->step(0.01)
                        ->inputMode('decimal')
                        ->suffix(fn (Component $component): string => $this->resolveCurrencyFromLivewire($component))
                        ->afterStateHydrated(function (TextInput $component, $state): void {
                            if (is_numeric($state) && (int) $state >= 50) {
                                $component->state(number_format((int) $state / 100, 2, '.', ''));
                            }
                        })
                        ->dehydrateStateUsing(fn ($state): int => (int) round((float) $state * 100))
                        ->default(0),

                    TextInput::make('settings.additional.description')
                        ->label('Payment Description')
                        ->helperText('What the respondent is paying for (shown on checkout)')
                        ->required()
                        ->maxLength(255)
                        ->default(''),
                ];
            });
    }

    private function resolveCurrencyFromLivewire(Component $component): string
    {
        $livewire = $component->getLivewire();

        if (! property_exists($livewire, 'form') || ! $livewire->form instanceof Form) {
            return '';
        }

        $form = $livewire->form;

        return once(fn (): string => StripePaymentSettingsData::defaultCurrencyFor($form->id));
    }

    private function buildTableColumn(FormFieldData $field): TextColumn
    {
        return TextColumn::make($field->code)
            ->label($field->label)
            ->badge()
            ->state(fn (mixed $record): ?string => $this->formatPaymentLabel($record->payment, ' · '))
            ->color(fn (mixed $record): ?string => $record->payment?->status->color())
            ->icon('heroicon-m-credit-card')
            ->searchable(false)
            ->sortable(false);
    }

    private function buildInfolistEntry(FormFieldData $field): TextEntry
    {
        return TextEntry::make($field->code)
            ->label($field->label)
            ->badge()
            ->state(fn (mixed $record): string => $this->formatPaymentLabel($record->payment, ' — ') ?? 'No payment')
            ->color(fn (mixed $record): string => $record->payment?->status->color() ?? 'gray')
            ->icon('heroicon-m-credit-card');
    }

    private function formatPaymentLabel(?Payment $payment, string $separator): ?string
    {
        if (! $payment instanceof Payment) {
            return null;
        }

        $settings = StripePaymentSettingsData::from([
            'amount' => $payment->amount,
            'currency' => $payment->currency,
        ]);

        return sprintf(
            '%s%s%s %s',
            $payment->status->label(),
            $separator,
            strtoupper($payment->currency),
            $settings->formattedAmount()
        );
    }
}
