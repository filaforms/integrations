<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Listeners;

use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Integrations\Contracts\ExternalIntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Jobs\ProcessIntegrationJob;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Pipelines\IntegrationContext;
use FilaForms\Integrations\Pipelines\IntegrationGuardPipeline;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class TriggerIntegrations implements ShouldQueue
{
    public function handle(FormSubmitted $event): void
    {
        $registry = app(IntegrationRegistry::class);

        $integrations = FormIntegration::query()
            ->where('form_id', $event->form->id)
            ->active()
            ->forEvent(IntegrationEvent::SUBMISSION_CREATED)
            ->with(['connection', 'form'])
            ->orderBy('position')
            ->get();

        if ($integrations->isEmpty()) {
            return;
        }

        $eventData = IntegrationEventData::fromSubmission(
            eventType: IntegrationEvent::SUBMISSION_CREATED,
            form: $event->form,
            submission: $event->submission,
        );

        foreach ($integrations as $integration) {
            $handler = $registry->get($integration->integration_key);

            if ($handler instanceof ExternalIntegrationInterface) {
                continue;
            }

            $context = new IntegrationContext(
                integration: $integration,
                eventData: $eventData,
                submission: $event->submission,
                handler: $handler,
            );

            $result = IntegrationGuardPipeline::process($context);

            if (! $result->shouldProcess()) {
                Log::debug('Integration skipped', [
                    'integration_id' => $integration->id,
                    'integration_key' => $integration->integration_key,
                    'reason' => $result->skipReason,
                ]);

                continue;
            }

            ProcessIntegrationJob::dispatch(
                integration: $integration,
                eventData: $eventData,
                submission: $event->submission,
            );
        }
    }
}
