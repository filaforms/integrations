<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Http\Controllers;

use Exception;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Integrations\Shared\GenericOAuthIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\IntegrationRegistry;
use FilaForms\Integrations\Services\OAuthTokenManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OAuthController extends Controller
{
    public function __construct(
        protected IntegrationRegistry $registry,
        protected OAuthTokenManager $tokenManager,
    ) {}

    public function redirect(IntegrationConnection $connection): RedirectResponse
    {
        abort_unless($connection->user_id === Auth::id(), 403);

        $integration = $this->registry->get($connection->provider);

        abort_unless($integration instanceof GenericOAuthIntegration, 404);

        return redirect($integration->buildOAuthRedirectUrl($connection));
    }

    public function callback(Request $request): View
    {
        $code = $request->query('code');
        $connectionId = $request->query('state');
        $error = $request->query('error');

        if ($error) {
            $integrationKey = $this->resolveIntegrationKey($connectionId);
            $this->deletePendingConnection($connectionId);

            return $this->complete(false, 'Provider returned error: '.$error, $integrationKey);
        }

        if (! $code || ! $connectionId) {
            $integrationKey = $this->resolveIntegrationKey($connectionId);
            $this->deletePendingConnection($connectionId);

            return $this->complete(false, 'Missing authorization code.', $integrationKey);
        }

        $connection = IntegrationConnection::find($connectionId);

        if (! $connection || $connection->user_id !== Auth::id()) {
            abort(403, 'Unauthorized.');
        }

        $integration = $this->registry->get($connection->provider);

        if (! $integration instanceof GenericOAuthIntegration) {
            return $this->complete(false, 'Unknown integration provider.');
        }

        $previousStatus = $connection->status;

        try {
            $integration->exchangeOAuthCode($code, $connection);
            $integration->afterOAuthCallback($connection);
            $connection->refresh();
            $connection->mergeOrMarkConnected();

            return $this->complete(true, 'Connected successfully.', $connection->provider);
        } catch (Exception $exception) {
            report($exception);

            if ($previousStatus === ConnectionStatus::Pending) {
                $connection->delete();
            } else {
                $connection->update(['status' => $previousStatus]);
            }

            return $this->complete(false, $exception->getMessage(), $connection->provider);
        }
    }

    private function complete(bool $success, string $message, ?string $integrationKey = null): View
    {
        return view('filaforms-integrations::oauth.callback-complete', [
            'success' => $success,
            'message' => $message,
            'integrationKey' => $integrationKey ?? 'unknown',
            'fallbackUrl' => '/',
        ]);
    }

    private function deletePendingConnection(mixed $connectionId): void
    {
        if (! $connectionId) {
            return;
        }

        $connection = IntegrationConnection::find($connectionId);

        if ($connection && $connection->user_id === Auth::id() && $connection->status === ConnectionStatus::Pending) {
            $connection->delete();
        }
    }

    private function resolveIntegrationKey(mixed $connectionId): ?string
    {
        if (! $connectionId) {
            return null;
        }

        return IntegrationConnection::where('id', $connectionId)->value('provider');
    }
}
