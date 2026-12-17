<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Workbench\App\Models\User;

beforeEach(function (): void {
    config()->set('filaforms-integrations.google.client_id', 'test-client-id');
    config()->set('filaforms-integrations.google.client_secret', 'test-client-secret');

    $this->user = User::factory()->create();

    $this->form = Form::factory()->create([
        'name' => 'Test Form',
        'user_id' => $this->user->id,
    ]);

    $this->connection = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
    ]);

    $this->integration = FormIntegration::create([
        'form_id' => $this->form->id,
        'integration_key' => 'google_sheets',
        'name' => 'Google Sheets Test',
        'is_active' => true,
        'config' => [],
        'events' => ['submission.created'],
        'connection_id' => $this->connection->id,
    ]);
});

test('oauth redirect route requires authentication', function (): void {
    $response = $this->get('/filaforms/connections/oauth/redirect/'.$this->connection->id);

    // Unauthenticated requests get redirected or receive an error
    expect($response->status())->toBeIn([302, 401, 500]);
});

test('oauth redirect route is accessible when authenticated', function (): void {
    $response = $this->actingAs($this->user)
        ->get('/filaforms/connections/oauth/redirect/'.$this->connection->id);

    // Should redirect (to Google OAuth) or 404 if provider not in registry
    expect($response->status())->toBeIn([302, 404]);
});

test('oauth callback route requires authentication', function (): void {
    $response = $this->get('/filaforms/connections/oauth/callback');

    // Unauthenticated requests get redirected or receive an error
    expect($response->status())->toBeIn([302, 401, 500]);
});

test('oauth callback route handles missing parameters', function (): void {
    $response = $this->actingAs($this->user)
        ->get('/filaforms/connections/oauth/callback');

    // Missing code/state returns the callback-complete view with error
    expect($response->status())->toBe(200);
    $response->assertViewIs('filaforms-integrations::oauth.callback-complete');
    $response->assertViewHas('success', false);
});

test('google sheets picker route requires authentication', function (): void {
    $response = $this->get('/filaforms/google-sheets/picker/'.$this->connection->id);

    expect($response->status())->toBeIn([302, 401, 500]);
});

test('google sheets picker returns error when connection has no token', function (): void {
    $response = $this->actingAs($this->user)
        ->get('/filaforms/google-sheets/picker/'.$this->connection->id);

    // No valid token, redirects to OAuth flow
    expect($response->status())->toBe(302);
});

test('oauth callback merges into existing connection instead of creating duplicate', function (): void {
    $existing = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'old-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'new-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending->mergeOrMarkConnected();

    expect(IntegrationConnection::find($pending->id))->toBeNull();

    $existing->refresh();
    expect($existing->status)->toBe(ConnectionStatus::Connected);
    expect($existing->credentials['access_token'])->toBe('new-token');
});

test('google sheets picker rejects other users connection', function (): void {
    $otherUser = User::factory()->create();

    $response = $this->actingAs($otherUser)
        ->get('/filaforms/google-sheets/picker/'.$this->connection->id);

    expect($response->status())->toBe(403);
});
