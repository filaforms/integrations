<?php

declare(strict_types=1);

use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Models\IntegrationConnection;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('mergeOrMarkConnected marks connection as connected when no duplicate exists', function (): void {
    $connection = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'new-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $connection->mergeOrMarkConnected();

    $connection->refresh();
    expect($connection->status)->toBe(ConnectionStatus::Connected);
    expect($connection->account_identifier)->toBe('user@gmail.com');
    expect(IntegrationConnection::count())->toBe(1);
});

test('mergeOrMarkConnected transfers credentials to existing connection and deletes pending', function (): void {
    $existing = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'old-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $formIntegrationConnectionId = $existing->id;

    $pending = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'new-token', 'refresh_token' => 'new-refresh'],
        'account_identifier' => 'user@gmail.com',
        'scopes' => ['spreadsheets'],
    ]);

    $pending->mergeOrMarkConnected();

    expect(IntegrationConnection::find($pending->id))->toBeNull();

    $existing->refresh();
    expect($existing->status)->toBe(ConnectionStatus::Connected);
    expect($existing->credentials['access_token'])->toBe('new-token');
    expect($existing->credentials['refresh_token'])->toBe('new-refresh');
    expect($existing->scopes)->toBe(['spreadsheets']);
    expect($existing->id)->toBe($formIntegrationConnectionId);
});

test('mergeOrMarkConnected does not merge connections from different users', function (): void {
    $otherUser = User::factory()->create();

    IntegrationConnection::create([
        'user_id' => $otherUser->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'other-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'my-token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending->mergeOrMarkConnected();

    $pending->refresh();
    expect($pending->status)->toBe(ConnectionStatus::Connected);
    expect(IntegrationConnection::count())->toBe(2);
});

test('mergeOrMarkConnected does not merge connections from different providers', function (): void {
    IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'stripe',
        'label' => 'Stripe',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['stripe_account_id' => 'acct_123'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'token'],
        'account_identifier' => 'user@gmail.com',
    ]);

    $pending->mergeOrMarkConnected();

    $pending->refresh();
    expect($pending->status)->toBe(ConnectionStatus::Connected);
    expect(IntegrationConnection::count())->toBe(2);
});

test('mergeOrMarkConnected does not merge when account_identifier is null', function (): void {
    IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'old'],
        'account_identifier' => null,
    ]);

    $pending = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'Google Sheets',
        'status' => ConnectionStatus::Pending,
        'credentials' => ['access_token' => 'new'],
        'account_identifier' => null,
    ]);

    $pending->mergeOrMarkConnected();

    $pending->refresh();
    expect($pending->status)->toBe(ConnectionStatus::Connected);
    expect(IntegrationConnection::count())->toBe(2);
});
