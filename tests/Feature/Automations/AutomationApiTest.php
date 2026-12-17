<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Integrations\Webhook\WebhookUrlValidator;
use FilaForms\Integrations\Models\WebhookSubscription;
use Workbench\App\Models\User;

beforeEach(function (): void {
    config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);

    $this->user = User::factory()->create();
    $this->form = Form::factory()->create([
        'name' => 'Contact Form',
        'user_id' => $this->user->id,
    ]);
    $this->otherForm = Form::factory()->create([
        'name' => 'Other Form',
        'user_id' => User::factory()->create()->id,
    ]);

    $this->actingAs($this->user, 'api');
});

describe('subscribe endpoint', function (): void {
    it('creates a subscription', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'form_id' => $this->form->id,
            'event' => 'submission.created',
            'platform' => 'zapier',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['id', 'status']);
        $response->assertJson(['status' => 'subscribed']);

        $this->assertDatabaseHas('webhook_subscriptions', [
            'form_id' => $this->form->id,
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'platform' => 'zapier',
        ]);
    });

    it('allows null platform', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://example.com/webhook',
            'form_id' => $this->form->id,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('webhook_subscriptions', [
            'form_id' => $this->form->id,
            'platform' => null,
        ]);
    });

    it('rejects invalid platform', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://example.com/webhook',
            'form_id' => $this->form->id,
            'platform' => 'invalid',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['platform']);
    });

    it('validates required fields', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['target_url', 'form_id']);
    });

    it('records the subscribing user as owner', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'form_id' => $this->form->id,
        ]);

        $response->assertStatus(201);

        expect(WebhookSubscription::find($response->json('id'))->user_id)->toBe($this->user->id);
    });

    it('refuses to subscribe to a form the user does not own', function (): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'form_id' => $this->otherForm->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['form_id']);

        $this->assertDatabaseMissing('webhook_subscriptions', ['form_id' => $this->otherForm->id]);
    });

    it('refuses a target url on a private address', function (string $targetUrl): void {
        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => $targetUrl,
            'form_id' => $this->form->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['target_url']);

        $this->assertDatabaseCount('webhook_subscriptions', 0);
    })->with([
        'loopback' => 'http://127.0.0.1/hook',
        'cloud metadata' => 'http://169.254.169.254/latest/meta-data',
        'private network' => 'https://10.0.0.5/hook',
    ]);

    it('refuses a target url whose host has a private IPv6 address', function (): void {
        $validator = Mockery::mock(WebhookUrlValidator::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $validator->shouldReceive('resolveAddresses')
            ->with('hooks.attacker.example')
            ->andReturn(['93.184.215.14', 'fd00::1']);
        app()->instance(WebhookUrlValidator::class, $validator);

        $response = $this->postJson('/api/filaforms/automations/subscribe', [
            'target_url' => 'https://hooks.attacker.example/hook',
            'form_id' => $this->form->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['target_url']);
    });
});

describe('unsubscribe endpoint', function (): void {
    it('deletes a subscription', function (): void {
        $subscription = WebhookSubscription::create([
            'user_id' => $this->user->id,
            'form_id' => $this->form->id,
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'event' => 'submission.created',
            'platform' => 'zapier',
        ]);

        $response = $this->deleteJson('/api/filaforms/automations/unsubscribe/'.$subscription->id);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'unsubscribed']);

        $this->assertDatabaseMissing('webhook_subscriptions', ['id' => $subscription->id]);
    });

    it('returns 404 for missing subscription', function (): void {
        $response = $this->deleteJson('/api/filaforms/automations/unsubscribe/nonexistent');

        $response->assertStatus(404);
    });

    it('does not delete a subscription owned by another user', function (): void {
        $subscription = WebhookSubscription::create([
            'user_id' => $this->otherForm->user_id,
            'form_id' => $this->otherForm->id,
            'target_url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
            'event' => 'submission.created',
        ]);

        $response = $this->deleteJson('/api/filaforms/automations/unsubscribe/'.$subscription->id);

        $response->assertStatus(404);

        $this->assertDatabaseHas('webhook_subscriptions', ['id' => $subscription->id]);
    });
});

describe('forms endpoint', function (): void {
    it('lists user forms', function (): void {
        Form::factory()->create([
            'name' => 'Another Form',
            'user_id' => $this->user->id,
        ]);

        $response = $this->getJson('/api/filaforms/automations/forms');

        $response->assertStatus(200);
        $response->assertJsonCount(2);
        $response->assertJsonFragment(['name' => 'Contact Form']);
        $response->assertJsonFragment(['name' => 'Another Form']);
    });

    it('only returns forms owned by authenticated user', function (): void {
        $otherUser = User::factory()->create();
        Form::factory()->create([
            'name' => 'Other User Form',
            'user_id' => $otherUser->id,
        ]);

        $response = $this->getJson('/api/filaforms/automations/forms');

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonMissing(['name' => 'Other User Form']);
    });
});

describe('submissions endpoint', function (): void {
    it('returns recent submissions for a form', function (): void {
        FormSubmission::factory()->create([
            'form_id' => $this->form->id,
            'data' => [
                'custom_fields' => [
                    'name' => 'Jane Doe',
                    'email' => 'jane@example.com',
                ],
            ],
        ]);

        $response = $this->getJson('/api/filaforms/automations/submissions?form_id='.$this->form->id);

        $response->assertStatus(200);
        $response->assertJsonFragment(['field_name' => 'Jane Doe']);
    });

    it('does not return submissions of a form the user does not own', function (): void {
        FormSubmission::factory()->create([
            'form_id' => $this->otherForm->id,
            'data' => ['custom_fields' => ['name' => 'Victim Person']],
        ]);

        $response = $this->getJson('/api/filaforms/automations/submissions?form_id='.$this->otherForm->id);

        $response->assertStatus(404);
        $response->assertJsonMissing(['field_name' => 'Victim Person']);
    });

    it('requires form_id parameter', function (): void {
        $response = $this->getJson('/api/filaforms/automations/submissions');

        $response->assertStatus(400);
    });
});

describe('auth test endpoint', function (): void {
    it('returns authenticated status with user info', function (): void {
        $response = $this->getJson('/api/filaforms/automations/auth/test');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'authenticated',
            'email' => $this->user->email,
            'name' => $this->user->name,
        ]);
    });
});
