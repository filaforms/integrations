<?php

declare(strict_types=1);

use Workbench\App\Models\User;

beforeEach(function (): void {
    config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
});

it('returns user email and name from auth test endpoint', function () {
    $user = User::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ]);

    $this->actingAs($user, 'api');

    $response = $this->getJson('/api/filaforms/automations/auth/test');

    $response->assertOk()
        ->assertJson([
            'status' => 'authenticated',
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
        ]);
});
