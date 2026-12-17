<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Listeners;

use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Notifications\Notification;
use Harris21\Fuse\Events\CircuitBreakerOpened;

class NotifyCircuitBreakerOpened
{
    public function handle(CircuitBreakerOpened $event): void
    {
        if (! str_starts_with($event->service, 'integration:')) {
            return;
        }

        $integrationId = substr($event->service, strlen('integration:'));
        $integration = FormIntegration::with('form.user')->find($integrationId);

        if (! $integration) {
            return;
        }

        $handler = app(IntegrationRegistry::class)->get($integration->integration_key);
        $name = $integration->name ?: ($handler?->getName() ?? 'Integration');

        $user = $integration->form->user;

        Notification::make()
            ->warning()
            ->title("{$name} temporarily paused")
            ->body('Multiple consecutive failures detected. The integration will automatically retry in a few minutes.')
            ->sendToDatabase($user);
    }
}
