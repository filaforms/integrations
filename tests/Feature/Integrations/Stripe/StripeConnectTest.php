<?php

declare(strict_types=1);

use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Models\IntegrationConnection;
use Stripe\StripeClient;
use Workbench\App\Models\User;

beforeEach(function (): void {
    config()->set('filaforms-integrations.stripe.secret_key', 'sk_test_platform');

    $this->user = User::factory()->create();
});

function mockStripeClient(array $options = []): void
{
    $mockAccounts = Mockery::mock();

    if (isset($options['create_account'])) {
        $mockAccounts->shouldReceive('create')
            ->andReturn((object) $options['create_account']);
    }

    if (isset($options['retrieve_account'])) {
        $mockAccounts->shouldReceive('retrieve')
            ->andReturn((object) array_merge(
                ['business_profile' => (object) ['name' => ''], 'email' => '', 'settings' => (object) ['dashboard' => (object) ['display_name' => '']]],
                $options['retrieve_account']
            ));
    }

    $mockAccountLinks = Mockery::mock();

    if (isset($options['create_link'])) {
        $mockAccountLinks->shouldReceive('create')
            ->andReturn((object) $options['create_link']);
    }

    $mockStripe = Mockery::mock(StripeClient::class)->makePartial();
    $mockStripe->accounts = $mockAccounts;
    $mockStripe->accountLinks = $mockAccountLinks;

    app()->instance(StripeClient::class, $mockStripe);
}

describe('connect (Account Links)', function (): void {
    it('creates stripe account and returns account link url', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
        ]);

        mockStripeClient([
            'create_account' => [
                'id' => 'acct_new123',
                'type' => 'standard',
            ],
            'create_link' => [
                'url' => 'https://connect.stripe.com/setup/s/test-onboarding-link',
                'expires_at' => time() + 300,
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/filaforms/connections/stripe/connect/'.$connection->id);

        $response->assertOk();
        $response->assertJsonStructure(['url']);

        expect($response->json('url'))->toContain('connect.stripe.com');

        $connection->refresh();
        expect($connection->credentials['stripe_account_id'])->toBe('acct_new123');
    });

    it('reuses existing stripe account id when already set', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe Connect',
            'status' => ConnectionStatus::Pending,
            'credentials' => [
                'stripe_account_id' => 'acct_existing456',
            ],
        ]);

        mockStripeClient([
            'create_link' => [
                'url' => 'https://connect.stripe.com/setup/s/test-link',
                'expires_at' => time() + 300,
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/filaforms/connections/stripe/connect/'.$connection->id);

        $response->assertOk();
        $response->assertJsonStructure(['url']);

        $connection->refresh();
        expect($connection->credentials['stripe_account_id'])->toBe('acct_existing456');
    });

    it('prevents unauthorized user from connecting', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
        ]);

        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->postJson('/filaforms/connections/stripe/connect/'.$connection->id);

        expect($response->status())->toBe(403);
    });
});

describe('callback (onboarding complete)', function (): void {
    it('marks connection as connected when onboarding is complete', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
            'credentials' => ['stripe_account_id' => 'acct_connected789'],
        ]);

        mockStripeClient([
            'retrieve_account' => [
                'id' => 'acct_connected789',
                'details_submitted' => true,
                'charges_enabled' => true,
                'business_profile' => (object) ['name' => 'Test Business'],
                'email' => 'test@example.com',
                'settings' => (object) ['dashboard' => (object) ['display_name' => 'Test']],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get('/filaforms/connections/stripe/callback?'.http_build_query([
                'account' => 'acct_connected789',
                'connection' => $connection->id,
            ]));

        $response->assertOk();
        $response->assertViewHas('success', true);

        $connection->refresh();
        expect($connection->credentials['stripe_account_id'])->toBe('acct_connected789');
        expect($connection->credentials['stripe_account_name'])->toBe('Test Business');
        expect($connection->credentials['stripe_account_email'])->toBe('test@example.com');
        expect($connection->status)->toBe(ConnectionStatus::Connected);
    });

    it('rejects callback when onboarding is not completed', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
            'credentials' => ['stripe_account_id' => 'acct_incomplete'],
        ]);

        mockStripeClient([
            'retrieve_account' => [
                'id' => 'acct_incomplete',
                'details_submitted' => false,
                'charges_enabled' => false,
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get('/filaforms/connections/stripe/callback?'.http_build_query([
                'account' => 'acct_incomplete',
                'connection' => $connection->id,
            ]));

        $response->assertOk();
        $response->assertViewHas('success', false);

        $connection->refresh();
        expect($connection->status)->toBe(ConnectionStatus::Pending);
    });

    it('ignores an account id in the query string that differs from the stored one', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
            'credentials' => ['stripe_account_id' => 'acct_mine'],
        ]);

        mockStripeClient([
            'retrieve_account' => [
                'id' => 'acct_mine',
                'details_submitted' => true,
                'business_profile' => (object) ['name' => 'My Business'],
                'email' => 'me@example.com',
            ],
        ]);

        $this->actingAs($this->user)
            ->get('/filaforms/connections/stripe/callback?'.http_build_query([
                'account' => 'acct_victim',
                'connection' => $connection->id,
            ]))
            ->assertOk();

        expect($connection->refresh()->credentials['stripe_account_id'])->toBe('acct_mine');
    });

    it('fails the callback when the connection has no stored account id', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
        ]);

        mockStripeClient([
            'retrieve_account' => ['id' => 'acct_victim', 'details_submitted' => true],
        ]);

        $response = $this->actingAs($this->user)
            ->get('/filaforms/connections/stripe/callback?'.http_build_query([
                'account' => 'acct_victim',
                'connection' => $connection->id,
            ]));

        $response->assertOk();
        $response->assertViewHas('success', false);

        expect($connection->refresh()->credentials)->toBeNull();
        expect($connection->status)->toBe(ConnectionStatus::Pending);
    });

    it('handles callback with missing parameters', function (): void {
        $response = $this->actingAs($this->user)
            ->get('/filaforms/connections/stripe/callback');

        $response->assertOk();
        $response->assertViewHas('success', false);
    });

    it('prevents unauthorized user from completing callback', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
            'credentials' => ['stripe_account_id' => 'acct_test'],
        ]);

        $otherUser = User::factory()->create();

        mockStripeClient([
            'retrieve_account' => [
                'id' => 'acct_test',
                'details_submitted' => true,
                'charges_enabled' => true,
            ],
        ]);

        $response = $this->actingAs($otherUser)
            ->get('/filaforms/connections/stripe/callback?'.http_build_query([
                'account' => 'acct_test',
                'connection' => $connection->id,
            ]));

        expect($response->status())->toBe(403);
    });
});

describe('authentication', function (): void {
    it('requires authentication for connect route', function (): void {
        $connection = IntegrationConnection::create([
            'user_id' => $this->user->id,
            'provider' => 'stripe',
            'label' => 'Stripe',
            'status' => ConnectionStatus::Pending,
        ]);

        $response = $this->postJson('/filaforms/connections/stripe/connect/'.$connection->id);

        expect($response->status())->toBeIn([302, 401]);
    });

    it('requires authentication for callback route', function (): void {
        $response = $this->getJson('/filaforms/connections/stripe/callback');

        expect($response->status())->toBeIn([302, 401]);
    });
});
