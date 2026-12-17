<?php

declare(strict_types=1);

use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Jobs\ProcessWebhookDeliveryJob;
use FilaForms\Integrations\Listeners\NotifyWebhookSubscriptions;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Support\Facades\Queue;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->form = Form::factory()->create([
        'name' => 'Contact Form',
        'user_id' => $this->user->id,
    ]);
});

it('notifies all matching subscriptions', function (): void {
    Queue::fake();

    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://example.com/webhook',
        'event' => 'submission.created',
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $this->form->id,
        'data' => [
            'custom_fields' => [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
            ],
        ],
    ]);

    $event = new FormSubmitted($this->form, $submission);
    $listener = new NotifyWebhookSubscriptions;
    $listener->handle($event);

    Queue::assertPushed(ProcessWebhookDeliveryJob::class, 2);

    Queue::assertPushed(fn (ProcessWebhookDeliveryJob $job): bool => $job->subscription->target_url === 'https://hooks.zapier.com/hooks/catch/123/abc'
        && $job->payload['form_name'] === 'Contact Form'
        && $job->payload['field_name'] === 'Jane Doe'
    );

    Queue::assertPushed(fn (ProcessWebhookDeliveryJob $job): bool => $job->subscription->target_url === 'https://example.com/webhook'
        && $job->payload['field_email'] === 'jane@example.com'
    );
});

it('does not notify subscriptions for other forms', function (): void {
    Queue::fake();

    $otherForm = Form::factory()->create([
        'name' => 'Other Form',
        'user_id' => $this->user->id,
    ]);

    WebhookSubscription::create([
        'form_id' => $otherForm->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/999/xyz',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $this->form->id,
        'data' => ['custom_fields' => ['name' => 'Test']],
    ]);

    $event = new FormSubmitted($this->form, $submission);
    $listener = new NotifyWebhookSubscriptions;
    $listener->handle($event);

    Queue::assertNothingPushed();
});

it('only notifies subscriptions matching the event', function (): void {
    Queue::fake();

    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/1',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/2',
        'event' => 'form.published',
        'platform' => AutomationPlatform::Zapier,
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $this->form->id,
        'data' => ['custom_fields' => ['name' => 'Test']],
    ]);

    $event = new FormSubmitted($this->form, $submission);
    $listener = new NotifyWebhookSubscriptions;
    $listener->handle($event);

    Queue::assertPushed(ProcessWebhookDeliveryJob::class, 1);

    Queue::assertPushed(fn (ProcessWebhookDeliveryJob $job): bool => $job->subscription->target_url === 'https://hooks.zapier.com/1');
});
