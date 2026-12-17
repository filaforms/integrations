<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe\Http;

use Exception;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripeIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;

class StripeConnectController
{
    protected ?StripeClient $stripe = null;

    protected function getStripeClient(): StripeClient
    {
        if ($this->stripe instanceof StripeClient) {
            return $this->stripe;
        }

        return $this->stripe = app()->bound(StripeClient::class)
            ? app(StripeClient::class)
            : new StripeClient(
                config('filaforms-integrations.stripe.secret_key') ?? ''
            );
    }

    public function connectFromConnection(IntegrationConnection $connection): JsonResponse
    {
        $this->authorizeConnectionOwnership($connection);

        try {
            $accountId = $connection->credentials['stripe_account_id'] ?? null;

            if (! $accountId) {
                $account = $this->getStripeClient()->accounts->create([
                    'type' => 'standard',
                ]);
                $accountId = $account->id;

                $connection->update([
                    'credentials' => array_merge($connection->credentials ?? [], [
                        'stripe_account_id' => $accountId,
                    ]),
                ]);
            }

            $accountLink = $this->getStripeClient()->accountLinks->create([
                'account' => $accountId,
                'type' => 'account_onboarding',
                'return_url' => route('filaforms.connections.stripe.callback', [
                    'connection' => $connection->id,
                ]),
                'refresh_url' => route('filaforms.connections.stripe.connect', [
                    'connection' => $connection->id,
                ]),
            ]);

            return response()->json(['url' => $accountLink->url]);
        } catch (Exception $exception) {
            Log::error('Stripe Connect account creation failed', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to start Stripe onboarding. Please try again.',
            ], 500);
        }
    }

    public function connectionCallback(Request $request): View
    {
        $connectionId = $request->query('connection');

        if (! $connectionId) {
            return $this->callbackView(false, 'Invalid callback parameters.');
        }

        $connection = IntegrationConnection::findOrFail($connectionId);
        $this->authorizeConnectionOwnership($connection);

        $accountId = $connection->credentials['stripe_account_id'] ?? null;

        if (! $accountId) {
            return $this->callbackView(false, 'Invalid callback parameters.');
        }

        try {
            $account = $this->getStripeClient()->accounts->retrieve($accountId);

            if (! $account->details_submitted) {
                return $this->callbackView(false, 'Onboarding was not completed. Please try again.');
            }

            $accountName = $account->business_profile->name
                ?? $account->settings->dashboard->display_name
                ?? '';
            $accountEmail = $account->email ?? '';

            $connection->update([
                'credentials' => [
                    'stripe_account_id' => $accountId,
                    'stripe_account_name' => $accountName,
                    'stripe_account_email' => $accountEmail,
                ],
                'account_identifier' => $accountEmail ?: $accountName,
            ]);

            $connection->mergeOrMarkConnected();

            return $this->callbackView(true, 'Stripe account connected successfully!');
        } catch (Exception $exception) {
            Log::error('Stripe Connect callback failed', [
                'error' => $exception->getMessage(),
            ]);

            return $this->callbackView(false, 'Stripe connection failed. Please try again.');
        }
    }

    private function authorizeConnectionOwnership(IntegrationConnection $connection): void
    {
        if ($connection->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }
    }

    protected function callbackView(bool $success, string $message): View
    {
        return view('filaforms-integrations::oauth.callback-complete', [
            'success' => $success,
            'message' => $message,
            'integrationKey' => StripeIntegration::KEY,
            'fallbackUrl' => '/',
        ]);
    }
}
