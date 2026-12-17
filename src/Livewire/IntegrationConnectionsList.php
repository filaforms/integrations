<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Livewire;

use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Integrations\Shared\GenericOAuthIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\ConnectionStarter;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class IntegrationConnectionsList extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        $registry = app(IntegrationRegistry::class);

        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('label')
                    ->label('Name')
                    ->description(fn (IntegrationConnection $record): ?string => $record->account_identifier)
                    ->icon(fn (IntegrationConnection $record) => $registry->get($record->provider)?->getIcon())
                    ->searchable()
                    ->sortable(),

                TextColumn::make('provider')
                    ->label('Service')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $registry->get($state)?->getName() ?? $state)
                    ->color('gray'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ConnectionStatus $state): string => $state->label())
                    ->color(fn (ConnectionStatus $state): string => $state->color())
                    ->icon(fn (ConnectionStatus $state): string => $state->icon()),

                TextColumn::make('updated_at')
                    ->label('Last updated')
                    ->since()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Connected by'),
            ])
            ->filters([
                SelectFilter::make('provider')
                    ->label('Service')
                    ->options(fn (): array => $registry->all()
                        ->filter(fn (IntegrationInterface $integration): bool => $integration->requiresConnection())
                        ->mapWithKeys(fn (IntegrationInterface $integration): array => [
                            $integration->getKey() => $integration->getName(),
                        ])
                        ->all()),

                SelectFilter::make('status')
                    ->options([
                        ConnectionStatus::Connected->value => ConnectionStatus::Connected->label(),
                        ConnectionStatus::Expired->value => ConnectionStatus::Expired->label(),
                        ConnectionStatus::Error->value => ConnectionStatus::Error->label(),
                        ConnectionStatus::Disconnected->value => ConnectionStatus::Disconnected->label(),
                    ]),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                $this->getViewDetailsAction(),
                $this->getReconnectAction(),
                $this->getDisconnectAction(),
                $this->getDeleteAction(),
            ])
            ->emptyStateHeading('No connected accounts yet')
            ->emptyStateDescription('Click "Add" to connect your first integration.')
            ->emptyStateIcon('heroicon-o-puzzle-piece');
    }

    /** @return Builder<IntegrationConnection> */
    protected function getTableQuery(): Builder
    {
        return IntegrationConnection::query()
            ->forCurrentUser()
            ->where('status', '!=', ConnectionStatus::Pending)
            ->with(['user']);
    }

    private function authorizeRecord(IntegrationConnection $record): void
    {
        abort_unless($record->user_id === Auth::id(), 403);
    }

    #[On('start-connection')]
    public function connectIntegration(string $integrationKey): void
    {
        ConnectionStarter::openPopup($this, $integrationKey);
    }

    protected function getViewDetailsAction(): Action
    {
        $registry = app(IntegrationRegistry::class);

        return Action::make('viewDetails')
            ->label('Details')
            ->icon('heroicon-o-eye')
            ->iconButton()
            ->color('gray')
            ->slideOver()
            ->modalHeading(fn (IntegrationConnection $record): string => $record->label)
            ->modalWidth('lg')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (IntegrationConnection $record) use ($registry): View {
                $this->authorizeRecord($record);

                return view('filaforms-integrations::filament.pages.connection-details', [
                    'connection' => $record->load(['user', 'formIntegrations.form', 'formIntegrations.latestDelivery']),
                    'integrationName' => $registry->get($record->provider)?->getName() ?? $record->provider,
                    'integrationIcon' => $registry->get($record->provider)?->getIcon() ?? 'heroicon-o-puzzle-piece',
                ]);
            });
    }

    protected function getReconnectAction(): Action
    {
        return Action::make('reconnect')
            ->label('Reconnect')
            ->icon('heroicon-o-arrow-path')
            ->iconButton()
            ->color('warning')
            ->visible(fn (?IntegrationConnection $record): bool => in_array($record?->status, [
                ConnectionStatus::Expired,
                ConnectionStatus::Error,
                ConnectionStatus::Disconnected,
            ]))
            ->action(function (IntegrationConnection $record): void {
                $this->authorizeRecord($record);

                $registry = app(IntegrationRegistry::class);
                $integration = $registry->get($record->provider);

                if (! $integration instanceof GenericOAuthIntegration) {
                    return;
                }

                $redirectUrl = $integration->buildOAuthRedirectUrl($record);
                $this->js(sprintf("window.open('%s', 'oauth', 'width=600,height=700')", $redirectUrl));
            });
    }

    protected function getDisconnectAction(): Action
    {
        return Action::make('disconnect')
            ->label('Disconnect')
            ->icon('heroicon-o-no-symbol')
            ->iconButton()
            ->color('warning')
            ->visible(fn (?IntegrationConnection $record): bool => $record?->status === ConnectionStatus::Connected)
            ->requiresConfirmation()
            ->modalHeading('Disconnect Account')
            ->modalDescription('This will revoke access tokens, deactivate all form integrations using this connection, and mark it as disconnected. You can reconnect later.')
            ->action(function (IntegrationConnection $record): void {
                $this->authorizeRecord($record);

                $registry = app(IntegrationRegistry::class);
                $integration = $registry->get($record->provider);

                if ($integration) {
                    $integration->revokeConnection($record);
                }

                $record->formIntegrations()->update(['is_active' => false]);
                $record->markDisconnected();

                Notification::make()
                    ->success()
                    ->title('Account disconnected')
                    ->body('The connection has been disconnected and all form integrations deactivated.')
                    ->send();
            });
    }

    protected function getDeleteAction(): Action
    {
        return Action::make('delete')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->iconButton()
            ->color('danger')
            ->visible(fn (?IntegrationConnection $record): bool => $record?->status === ConnectionStatus::Disconnected)
            ->requiresConfirmation()
            ->modalHeading('Delete Connection')
            ->modalDescription('This will permanently remove the connection record. Form integrations that used this connection will lose their reference. This cannot be undone.')
            ->action(function (IntegrationConnection $record): void {
                $this->authorizeRecord($record);

                $record->formIntegrations()->update(['connection_id' => null]);
                $record->delete();

                Notification::make()
                    ->success()
                    ->title('Connection deleted')
                    ->send();
            });
    }

    #[On('connection-complete')]
    public function handleConnectionComplete(string $integrationKey): void
    {
        $this->resetTable();

        Notification::make()
            ->success()
            ->title('Account connected')
            ->body("Your {$integrationKey} account has been connected successfully.")
            ->send();
    }

    #[On('connection-failed')]
    public function handleConnectionFailed(string $integrationKey, string $message): void
    {
        Notification::make()
            ->danger()
            ->title('Connection failed')
            ->body($message)
            ->persistent()
            ->actions([
                Action::make('retry')
                    ->label('Try Again')
                    ->button()
                    ->dispatch('retry-connection', ['integrationKey' => $integrationKey]),
            ])
            ->send();
    }

    #[On('retry-connection')]
    public function retryConnection(string $integrationKey): void
    {
        ConnectionStarter::openPopup($this, $integrationKey);
    }

    public function render(): View
    {
        return view('filaforms-integrations::livewire.integration-connections-list');
    }
}
