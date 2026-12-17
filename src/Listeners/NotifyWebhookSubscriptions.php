<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Listeners;

use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Integrations\Jobs\ProcessWebhookDeliveryJob;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyWebhookSubscriptions implements ShouldQueue
{
    public function handle(FormSubmitted $event): void
    {
        $subscriptions = WebhookSubscription::where('form_id', $event->form->id)
            ->where('event', 'submission.created')
            ->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $payload = $this->buildPayload($event);

        foreach ($subscriptions as $subscription) {
            ProcessWebhookDeliveryJob::dispatch($subscription, $payload);
        }
    }

    private function buildPayload(FormSubmitted $event): array
    {
        $submission = $event->submission;

        $data = [
            'id' => $submission->id,
            'form_id' => $event->form->id,
            'form_name' => $event->form->name,
            'submitted_at' => $submission->created_at->toIso8601String(),
        ];

        foreach (($submission->data['custom_fields'] ?? []) as $key => $value) {
            $data['field_'.$key] = $value;
        }

        return $data;
    }
}
