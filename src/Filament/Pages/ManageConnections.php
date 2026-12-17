<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Pages;

use BackedEnum;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Integrations\Filament\Actions\AddConnectionAction;
use Filament\Pages\Page;
use Filament\Panel;
use UnitEnum;

class ManageConnections extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $navigationLabel = 'Integrations';

    protected static ?string $title = 'Integration Connections';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filaforms-integrations::filament.pages.manage-connections';

    public static function getNavigationGroup(): string|null|UnitEnum
    {
        return FilaFormsPlugin::get()?->getNavigationGroup()
            ?? __('filaforms::admin.navigation.group');
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return FilaFormsPlugin::get()?->getIntegrationsSlug() ?? 'forms/integrations';
    }

    protected function getHeaderActions(): array
    {
        return [
            AddConnectionAction::make(),
        ];
    }

    public function connectIntegration(string $integrationKey): void
    {
        $this->unmountAction();

        $this->dispatch('start-connection', integrationKey: $integrationKey);
    }
}
