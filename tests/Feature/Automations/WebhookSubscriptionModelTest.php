<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Support\Facades\Http;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->form = Form::factory()->create([
        'name' => 'Contact Form',
        'user_id' => $this->user->id,
    ]);
});

it('creates a webhook subscription with platform', function (): void {
    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    expect($subscription)
        ->form_id->toBe($this->form->id)
        ->target_url->toBe('https://hooks.zapier.com/hooks/catch/123/abc')
        ->event->toBe('submission.created')
        ->platform->toBe(AutomationPlatform::Zapier);
});

it('allows null platform', function (): void {
    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://example.com/webhook',
        'event' => 'submission.created',
    ]);

    expect($subscription->platform)->toBeNull();
});

it('belongs to a form', function (): void {
    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    expect($subscription->form)->toBeInstanceOf(Form::class);
    expect($subscription->form->id)->toBe($this->form->id);
});

it('notifies target url with payload', function (): void {
    Http::fake([
        'hooks.zapier.com/*' => Http::response([], 200),
    ]);

    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    $result = $subscription->notify(['form_name' => 'Test']);

    expect($result)->toBeTrue();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://hooks.zapier.com/hooks/catch/123/abc'
        && $request['form_name'] === 'Test'
    );
});

it('returns false on failed notification', function (): void {
    Http::fake(['*' => Http::response('Not Found', 404)]);

    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/bad',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);

    $result = $subscription->notify(['test' => true]);

    expect($result)->toBeFalse();
});

it('does not notify a target url on a private address', function (): void {
    Http::fake();

    $subscription = WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'http://127.0.0.1/hook',
        'event' => 'submission.created',
    ]);

    expect($subscription->notify(['test' => true]))->toBeFalse();

    Http::assertNothingSent();
});

it('scopes by platform', function (): void {
    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://hooks.zapier.com/1',
        'event' => 'submission.created',
        'platform' => AutomationPlatform::Zapier,
    ]);
    WebhookSubscription::create([
        'form_id' => $this->form->id,
        'target_url' => 'https://example.com/webhook',
        'event' => 'submission.created',
        'platform' => null,
    ]);

    expect(WebhookSubscription::where('platform', AutomationPlatform::Zapier)->count())->toBe(1);
    expect(WebhookSubscription::whereNull('platform')->count())->toBe(1);
});
