<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Components;

use Closure;
use Filament\Forms\Components\Field;

class StripePaymentSummaryField extends Field
{
    protected string $view = 'filaforms-integrations::forms.stripe-payment-summary';

    protected string $description = 'Payment';

    protected Closure|string $formattedAmount = '$0.00';

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function formattedAmount(Closure|string $formattedAmount): static
    {
        $this->formattedAmount = $formattedAmount;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getFormattedAmount(): string
    {
        return $this->evaluate($this->formattedAmount);
    }
}
