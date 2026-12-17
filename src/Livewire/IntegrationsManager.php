<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Livewire;

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Actions\DeleteFormIntegrationAction;
use FilaForms\Integrations\Actions\ToggleFormIntegrationAction;
use FilaForms\Integrations\Contracts\ExternalIntegrationInterface;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Filament\Schemas\IntegrationFormSchema;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Models\IntegrationDelivery;
use FilaForms\Integrations\Services\ConnectionStarter;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class IntegrationsManager extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    #[Locked]
    public string $formId;

    protected ?Form $formRecord = null;

    public function mount(string $formId): void
    {
        $this->formId = $formId;

        $this->getFormRecord();
    }

    protected function getFormRecord(): Form
    {
        if (! $this->formRecord) {
            $form = Form::findOrFail($this->formId);

            if (Gate::getPolicyFor($form)) {
                Gate::authorize('update', $form);
            } else {
                abort_unless((string) $form->user_id === (string) Auth::id(), 403);
            }

            $this->formRecord = $form;
        }

        return $this->formRecord;
    }

    protected function findFormIntegration(string $integrationId): FormIntegration
    {
        return FormIntegration::query()
            ->where('form_id', $this->getFormRecord()->id)
            ->find($integrationId) ?? abort(404);
    }

    /**
     * @return Collection<int, FormIntegration>
     */
    public function getConfiguredIntegrations(): Collection
    {
        /** @var HasMany<FormIntegration, Form> $relation */
        $relation = $this->getFormRecord()->integrations(); // @phpstan-ignore method.notFound

        return $relation
            ->orderBy('position')
            ->get();
    }

    /**
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function getAvailableIntegrations(): SupportCollection
    {
        $registry = app(IntegrationRegistry::class);
        $formId = $this->formId;

        return $registry->all() // @phpstan-ignore return.type
            ->map(function ($integration) use ($formId): array {
                $isExternal = $integration instanceof ExternalIntegrationInterface;

                $data = [
                    'key' => $integration->getKey(),
                    'name' => $integration->getName(),
                    'description' => $integration->getDescription(),
                    'icon' => $integration->getIcon(),
                    'category' => $integration->getCategory(),
                    'is_external' => $isExternal,
                ];

                if ($isExternal) {
                    $data['external_url'] = $integration->getExternalUrl();
                    $data['subscription_count'] = $integration->getSubscriptionCount($formId);
                }

                return $data;
            })
            ->sortBy('name')
            ->values();
    }

    public function toggleIntegration(string $integrationId): void
    {
        $this->findFormIntegration($integrationId);

        $integration = app(ToggleFormIntegrationAction::class)->execute($integrationId);

        Notification::make()
            ->success()
            ->title($integration->is_active ? 'Integration enabled' : 'Integration disabled')
            ->send();
    }

    public function deleteIntegration(string $integrationId): void
    {
        $this->findFormIntegration($integrationId);

        app(DeleteFormIntegrationAction::class)->execute($integrationId);

        Notification::make()
            ->success()
            ->title('Integration deleted')
            ->send();
    }

    public function connectIntegration(string $integrationKey): void
    {
        $integration = app(IntegrationRegistry::class)->get($integrationKey);

        if (! $integration) {
            Notification::make()
                ->danger()
                ->title('Integration not found')
                ->send();

            return;
        }

        $this->mountAction('configureIntegration', [
            'integration_key' => $integrationKey,
        ]);
    }

    public function editIntegration(string $integrationId): void
    {
        $this->findFormIntegration($integrationId);

        $this->mountAction('editIntegrationAction', [
            'integration_id' => $integrationId,
        ]);
    }

    public function viewDeliveries(string $integrationId): void
    {
        $this->findFormIntegration($integrationId);

        $this->mountAction('viewDeliveriesAction', [
            'integration_id' => $integrationId,
        ]);
    }

    protected function configureIntegrationAction(): Action
    {
        return Action::make('configureIntegration')
            ->modalHeading(fn (array $arguments): string => 'Connect '.(app(IntegrationRegistry::class)
                ->get($arguments['integration_key'])
                ?->getName() ?? 'Integration'))
            ->slideOver()
            ->schema(function (array $arguments): array {
                return IntegrationFormSchema::make([
                    'integration_key' => $arguments['integration_key'],
                    'form_id' => $this->formId,
                ]);
            })
            ->action(function (array $data, array $arguments): void {
                $registry = app(IntegrationRegistry::class);
                $handler = $registry->get($arguments['integration_key']);

                $connectionId = $data['connection_id'] ?? null;

                $config = collect($data)
                    ->except(['integration_key', 'name', 'events', 'is_active', 'connection_id'])
                    ->all();

                FormIntegration::create([
                    'form_id' => $this->formId,
                    'integration_key' => $arguments['integration_key'],
                    'connection_id' => $connectionId,
                    'name' => $data['name'] ?: ($handler?->getName() ?? 'Integration'),
                    'config' => $config,
                    'events' => [IntegrationEvent::SUBMISSION_CREATED->value],
                    'is_active' => $data['is_active'] ?? true,
                    'position' => FormIntegration::where('form_id', $this->formId)->max('position') + 1,
                ]);

                Notification::make()
                    ->success()
                    ->title('Integration connected')
                    ->body('The integration has been configured successfully.')
                    ->send();
            });
    }

    protected function editIntegrationAction(): Action
    {
        return Action::make('editIntegrationAction')
            ->modalHeading(function (array $arguments): string {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);
                $integration = app(IntegrationRegistry::class)->get($formIntegration->integration_key);

                return 'Edit '.($integration?->getName() ?? 'Integration');
            })
            ->slideOver()
            ->fillForm(function (array $arguments): array {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);

                return array_merge(
                    [
                        'integration_key' => $formIntegration->integration_key,
                        'name' => $formIntegration->name,
                        'is_active' => $formIntegration->is_active,
                        'connection_id' => $formIntegration->connection_id,
                    ],
                    array_filter($formIntegration->config ?? [], fn ($value): bool => $value !== null)
                );
            })
            ->schema(function (array $arguments): array {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);

                return IntegrationFormSchema::make([
                    'integration_key' => $formIntegration->integration_key,
                    'integration_id' => $formIntegration->id,
                    'form_id' => $this->formId,
                ]);
            })
            ->action(function (array $data, array $arguments): void {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);

                $registry = app(IntegrationRegistry::class);
                $handler = $registry->get($formIntegration->integration_key);
                $connectionId = $data['connection_id'] ?? null;

                $config = collect($data)
                    ->except(['integration_key', 'name', 'events', 'is_active', 'connection_id'])
                    ->all();

                $formIntegration->update([
                    'name' => $data['name'] ?: ($handler?->getName() ?? 'Integration'),
                    'connection_id' => $connectionId,
                    'config' => $config,
                    'events' => [IntegrationEvent::SUBMISSION_CREATED->value],
                    'is_active' => $data['is_active'] ?? true,
                ]);

                Notification::make()
                    ->success()
                    ->title('Integration updated')
                    ->body('The integration has been updated successfully.')
                    ->send();
            });
    }

    protected function viewDeliveriesAction(): Action
    {
        return Action::make('viewDeliveriesAction')
            ->modalHeading(function (array $arguments): string {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);
                $handler = app(IntegrationRegistry::class)->get($formIntegration->integration_key);
                $integrationName = $formIntegration->name ?: ($handler?->getName() ?? 'Integration');

                return "{$integrationName} events log";
            })
            ->modalDescription(function (array $arguments): string {
                $formIntegration = $this->findFormIntegration($arguments['integration_id']);
                $handler = app(IntegrationRegistry::class)->get($formIntegration->integration_key);
                $integrationName = $formIntegration->name ?: ($handler?->getName() ?? 'this integration');

                return "This log keeps track of all submission sync requests sent to {$integrationName}.";
            })
            ->modalContent(function (array $arguments) {
                $deliveries = IntegrationDelivery::where('form_integration_id', $this->findFormIntegration($arguments['integration_id'])->id)
                    ->latest('created_at')
                    ->limit(50)
                    ->get();

                return view('filaforms-integrations::components.delivery-log', [
                    'deliveries' => $deliveries,
                ]);
            })
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    public function connectAccountAction(): Action
    {
        return Action::make('connectAccount')
            ->label('Connect New Account')
            ->color('primary')
            ->requiresConfirmation(false)
            ->action(function (array $arguments): void {
                $integrationKey = $arguments['integration_key'] ?? null;

                if (! $integrationKey) {
                    return;
                }

                ConnectionStarter::openPopup($this, $integrationKey);
            });
    }

    #[On('connection-complete')]
    public function handleConnectionComplete(string $integrationKey): void
    {
        $latestConnection = IntegrationConnection::query()
            ->forCurrentUser()
            ->forProvider($integrationKey)
            ->connected()
            ->latest('connected_at')
            ->first();

        Notification::make()
            ->success()
            ->title('Account connected')
            ->body("Your {$integrationKey} account has been connected successfully.")
            ->send();

        if ($latestConnection) {
            $this->dispatch('select-new-connection', connectionId: $latestConnection->id);
        }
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
        return view('filaforms-integrations::livewire.integrations-manager');
    }
}
