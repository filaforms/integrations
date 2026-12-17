<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Storage\GoogleSheets\Filament;

use Filament\Forms\Components\Field;

class SpreadsheetSelectorField extends Field
{
    protected string $view = 'filaforms-integrations::forms.components.spreadsheet-selector-field';

    protected ?string $connectionId = null;

    public function connectionId(?string $connectionId): static
    {
        $this->connectionId = $connectionId;

        return $this;
    }

    public function getConnectionId(): ?string
    {
        return $this->connectionId;
    }
}
