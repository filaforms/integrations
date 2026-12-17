<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Actions;

use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Actions\Action;
use Illuminate\Contracts\View\View;

class AddConnectionAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->name('add')
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->modalHeading('Connect a new account')
            ->modalDescription('Choose an integration to connect your account.')
            ->modalWidth('2xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (): View {
                $registry = app(IntegrationRegistry::class);

                $integrations = $registry->all()
                    ->filter(fn ($integration): bool => $integration->requiresConnection())
                    ->map(fn ($integration): array => [
                        'key' => $integration->getKey(),
                        'name' => $integration->getName(),
                        'description' => $integration->getDescription(),
                        'icon' => $integration->getIcon(),
                    ])
                    ->sortBy('name')
                    ->values();

                return view(
                    'filaforms-integrations::filament.pages.add-connection',
                    ['integrations' => $integrations]
                );
            });
    }
}
