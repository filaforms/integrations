<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Tables;

use FilaForms\Integrations\Filament\Actions\TestWebhookAction;
use FilaForms\Integrations\Integrations\Webhook\WebhookIntegration;
use FilaForms\Integrations\Models\FormIntegration;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class IntegrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('latestDelivery'))
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('integration_key')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color('primary'),

                TextColumn::make('events')
                    ->label('Events')
                    ->badge()
                    ->state(fn (FormIntegration $record): string => collect($record->events)
                        ->map(fn (string $event) => Str::headline($event))
                        ->join(', ')
                    )
                    ->color('gray'),

                ToggleColumn::make('is_active')
                    ->label('Active'),

                TextColumn::make('latest_delivery_status')
                    ->label('Last Status')
                    ->state(function (FormIntegration $record): string {
                        $delivery = $record->latestDelivery;
                        if (! $delivery) {
                            return 'Never delivered';
                        }

                        return $delivery->status->label();
                    })
                    ->badge()
                    ->color(function (FormIntegration $record): string {
                        $delivery = $record->latestDelivery;
                        if (! $delivery) {
                            return 'gray';
                        }

                        return $delivery->status->color();
                    }),

                TextColumn::make('tags')
                    ->label('Tags')
                    ->badge()
                    ->separator(',')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->headerActions([
                CreateAction::make()
                    ->label('Add Integration')
                    ->mutateDataUsing(function (array $data): array {
                        if (! isset($data['config'])) {
                            $data['config'] = [];
                        }

                        return $data;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    TestWebhookAction::make()
                        ->visible(fn (FormIntegration $record): bool => $record->integration_key === WebhookIntegration::KEY),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
            ])
            ->emptyStateHeading('No integrations configured')
            ->emptyStateDescription('Add a webhook or other integration to automate actions when forms are submitted.')
            ->emptyStateIcon('heroicon-o-globe-alt');
    }
}
