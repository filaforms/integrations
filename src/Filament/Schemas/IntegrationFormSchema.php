<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Schemas;

use FilaForms\Integrations\Integrations\Webhook\WebhookIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\ConnectionStarter;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;

class IntegrationFormSchema
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function make(array $context = []): array
    {
        $registry = app(IntegrationRegistry::class);
        $integrationKey = $context['integration_key'] ?? WebhookIntegration::KEY;
        $integration = $registry->get($integrationKey);
        $requiresConnection = $integration?->requiresConnection() ?? false;

        return [
            TextInput::make('name')
                ->label('Name')
                ->placeholder(function (mixed $get) use ($registry, $integrationKey): string {
                    $key = $get('integration_key') ?? $integrationKey;
                    $registeredIntegration = $registry->get($key);

                    return $registeredIntegration?->getName() ?? 'Integration';
                })
                ->maxLength(255),

            Hidden::make('integration_key')
                ->default($integrationKey),

            Select::make('connection_id')
                ->label('Connected Account')
                ->options(function () use ($integrationKey): array {
                    return IntegrationConnection::query()
                        ->forCurrentUser()
                        ->forProvider($integrationKey)
                        ->connected()
                        ->get()
                        ->mapWithKeys(fn (IntegrationConnection $conn): array => [
                            $conn->id => $conn->account_identifier
                                ? sprintf('%s (%s)', $conn->account_identifier, $conn->label)
                                : $conn->label,
                        ])
                        ->all();
                })
                ->required()
                ->helperText('Select a connected account or connect a new one.')
                ->afterLabel(
                    Action::make('connectNewAccount')
                        ->label('Connect New Account')
                        ->icon('heroicon-o-plus')
                        ->size('sm')
                        ->link()
                        ->action(function ($livewire) use ($integrationKey): void {
                            ConnectionStarter::openPopup($livewire, $integrationKey);
                        })
                )
                ->visible($requiresConnection)
                ->searchable()
                ->live()
                ->afterStateUpdated(function (Set $set, $livewire) use ($integration): void {
                    if (method_exists($integration, 'onConnectionChanged')) {
                        $integration->onConnectionChanged($set);
                    }

                    $livewire->dispatch('integration-connection-changed');
                }),

            Grid::make(1)
                ->schema(function (mixed $get) use ($registry, $context): array {
                    $key = $get('integration_key') ?? WebhookIntegration::KEY;
                    $registeredIntegration = $registry->get($key);

                    if (! $registeredIntegration) {
                        return [];
                    }

                    $context['connection_id'] = $get('connection_id');

                    return $registeredIntegration->getConfigSchema($context);
                })
                ->live(),

        ];
    }
}
