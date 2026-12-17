<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Pages;

use BackedEnum;
use FilaForms\Core\Filament\Actions\ShareFormAction;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Models\Form;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Size;

class ManageIntegrations extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FormResource::class;

    protected static ?string $navigationLabel = 'Integrate';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected string $view = 'filaforms-integrations::filament.pages.manage-integrations';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        /** @var Form $record */
        $record = $this->record;

        return $record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->icon('heroicon-o-pencil-square')
                ->size(Size::Small)
                ->slideOver()
                ->after(function (): void {
                    $this->dispatch('form-updated');
                }),
            ShareFormAction::make()
                ->color('gray')
                ->record($this->record),
        ];
    }
}
