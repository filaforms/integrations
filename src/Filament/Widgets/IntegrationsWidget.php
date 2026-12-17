<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Widgets;

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Actions\DeleteFormIntegrationAction;
use FilaForms\Integrations\Actions\ToggleFormIntegrationAction;
use FilaForms\Integrations\Contracts\ExternalIntegrationInterface;
use FilaForms\Integrations\Filament\Pages\ManageIntegrations;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\On;

class IntegrationsWidget extends Widget
{
    protected string $view = 'filaforms-integrations::filament.widgets.integrations';

    protected int|string|array $columnSpan = 'full';

    public Form $record;

    #[On('integrations-updated')]
    public function refreshIntegrations(): void
    {
        $this->record->load('integrations');
    }

    /**
     * Get all configured FormIntegration records for this form.
     *
     * @return Collection<int, FormIntegration>
     */
    public function getConfiguredIntegrations(): Collection
    {
        /** @var HasMany<FormIntegration, Form> $relation */
        $relation = $this->record->integrations(); // @phpstan-ignore method.notFound

        return $relation
            ->orderBy('position')
            ->get();
    }

    /**
     * Get all available integration types from the registry.
     *
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function getAvailableIntegrations(): SupportCollection
    {
        $registry = app(IntegrationRegistry::class);

        return $registry->all() // @phpstan-ignore return.type
            ->map(function ($integration): array {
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
                    $data['subscription_count'] = $integration->getSubscriptionCount($this->record->id);
                }

                return $data;
            })
            ->sortBy('name')
            ->values();
    }

    public function toggleIntegration(string $integrationId): void
    {
        $integration = FormIntegration::find($integrationId);

        if (! $integration || $integration->form_id !== $this->record->id) {
            return;
        }

        $integration = app(ToggleFormIntegrationAction::class)->execute($integrationId);

        Notification::make()
            ->success()
            ->title($integration->is_active ? 'Integration enabled' : 'Integration disabled')
            ->send();

        $this->record->load('integrations');
    }

    public function deleteIntegration(string $integrationId): void
    {
        $integration = FormIntegration::find($integrationId);

        if (! $integration || $integration->form_id !== $this->record->id) {
            return;
        }

        app(DeleteFormIntegrationAction::class)->execute($integrationId);

        Notification::make()
            ->success()
            ->title('Integration deleted')
            ->send();

        $this->record->load('integrations');
    }

    public function connectIntegration(string $integrationKey): void
    {
        $this->dispatch('connect-integration', integrationKey: $integrationKey)->to(ManageIntegrations::class);
    }

    public function editIntegration(string $integrationId): void
    {
        $this->dispatch('edit-integration', integrationId: $integrationId)->to(ManageIntegrations::class);
    }

    public function viewDeliveries(string $integrationId): void
    {
        $this->dispatch('view-deliveries', integrationId: $integrationId)->to(ManageIntegrations::class);
    }
}
