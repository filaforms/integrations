<?php

declare(strict_types=1);

use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Livewire\IntegrationConnectionsList;
use FilaForms\Integrations\Models\IntegrationConnection;
use Livewire\Livewire;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->otherUser = User::factory()->create();

    $this->ownConnection = IntegrationConnection::create([
        'user_id' => $this->user->id,
        'provider' => 'google_sheets',
        'label' => 'My Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'mine'],
    ]);
    $this->otherConnection = IntegrationConnection::create([
        'user_id' => $this->otherUser->id,
        'provider' => 'google_sheets',
        'label' => 'Their Sheets',
        'status' => ConnectionStatus::Connected,
        'credentials' => ['access_token' => 'theirs'],
    ]);

    $this->actingAs($this->user);
});

it('lists only the current user connections', function (): void {
    Livewire::test(IntegrationConnectionsList::class)
        ->assertCanSeeTableRecords([$this->ownConnection])
        ->assertCanNotSeeTableRecords([$this->otherConnection]);
});

it('ignores a client supplied user id', function (): void {
    Livewire::test(IntegrationConnectionsList::class, ['userId' => $this->otherUser->id])
        ->assertCanSeeTableRecords([$this->ownConnection])
        ->assertCanNotSeeTableRecords([$this->otherConnection]);
});

it('does not disconnect or delete another user connection', function (): void {
    $disconnected = IntegrationConnection::create([
        'user_id' => $this->otherUser->id,
        'provider' => 'google_sheets',
        'label' => 'Their Old Sheets',
        'status' => ConnectionStatus::Disconnected,
    ]);

    $component = Livewire::test(IntegrationConnectionsList::class)
        ->assertTableActionVisible('disconnect', $this->ownConnection);

    rescue(fn () => $component->callTableAction('disconnect', $this->otherConnection), report: false);
    rescue(fn () => $component->callTableAction('delete', $disconnected), report: false);

    expect($this->otherConnection->refresh())
        ->status->toBe(ConnectionStatus::Connected)
        ->credentials->toBe(['access_token' => 'theirs']);
    expect(IntegrationConnection::find($disconnected->id))->not->toBeNull();
});
