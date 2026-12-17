<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Enums\DeliveryStatus;
use FilaForms\Integrations\Jobs\ProcessWebhookDeliveryJob;
use FilaForms\Integrations\Models\IntegrationDelivery;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->form = Form::factory()->create([
        'name' => 'Contact Form',
        'user_id' => $this->user->id,
    ]);
    $this->subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);
    $this->payload = [
        'id' => 'sub_01',
        'form_name' => 'Contact Form',
        'field_name' => 'Jane Doe',
        'field_email' => 'jane@example.com',
    ];
});

it('creates delivery with SUCCESS status on HTTP 200', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response('OK', 200),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);
    $job->handle();

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect($delivery)
        ->status->toBe(DeliveryStatus::SUCCESS)
        ->attempts->toBe(1)
        ->response_status->toBe(200)
        ->response_body->toBe('OK')
        ->webhook_subscription_id->toBe($this->subscription->id)
        ->form_integration_id->toBeNull()
        ->request_payload->toBe($this->payload);
});

it('creates delivery with RETRYING status on HTTP 500', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response('Internal Server Error', 500),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);

    try {
        $job->handle();
    } catch (Exception) {
        // Expected — job throws to trigger queue retry
    }

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect($delivery)
        ->status->toBe(DeliveryStatus::RETRYING)
        ->attempts->toBe(1)
        ->error_message->toContain('500')
        ->next_retry_at->not->toBeNull();
});

it('creates delivery with error message on connection error', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => fn () => throw new ConnectionException('Connection timed out'),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);

    try {
        $job->handle();
    } catch (Exception) {
        // Expected — job throws to trigger queue retry
    }

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect($delivery)
        ->attempts->toBe(1)
        ->error_message->toContain('Connection timed out');
});

it('stores request payload in the delivery record', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response('OK', 200),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);
    $job->handle();

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect($delivery->request_payload)
        ->toBe($this->payload)
        ->and($delivery->request_payload['form_name'])->toBe('Contact Form');
});

it('refuses to deliver to a target url on a private address', function (): void {
    Http::fake();

    $this->subscription->update(['target_url' => 'http://169.254.169.254/latest/meta-data']);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);
    $job->handle();

    Http::assertNothingSent();

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect($delivery)
        ->status->toBe(DeliveryStatus::FAILED)
        ->error_code->toBe('INVALID_URL');
});

it('does not follow redirects from the target url', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response('', 302, ['Location' => 'https://internal.example.com/admin']),
        'internal.example.com/*' => Http::response('secret', 200),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);

    try {
        $job->handle();
    } catch (Exception) {
    }

    Http::assertSentCount(1);
});

it('stores only a truncated response body', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response(str_repeat('a', 5000), 200),
    ]);

    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);
    $job->handle();

    $delivery = IntegrationDelivery::query()
        ->where('webhook_subscription_id', $this->subscription->id)
        ->sole();

    expect(strlen($delivery->response_body))->toBeLessThanOrEqual(1003);
});

it('returns correct tags for Horizon', function (): void {
    $job = new ProcessWebhookDeliveryJob($this->subscription, $this->payload);

    expect($job->tags())->toBe([
        'webhook-delivery',
        "subscription:{$this->subscription->id}",
        'platform:zapier',
    ]);
});
