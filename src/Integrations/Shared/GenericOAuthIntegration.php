<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Shared;

use Exception;
use FilaForms\Integrations\Data\OAuthTokenData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\FieldMapper;
use FilaForms\Integrations\Services\OAuthTokenManager;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Generic base class for OAuth-based API integrations
 *
 * Extends GenericApiIntegration with OAuth token management.
 * Covers 28+ OAuth integrations.
 */
abstract class GenericOAuthIntegration extends GenericApiIntegration
{
    public function __construct(
        protected FieldMapper $fieldMapper,
        protected OAuthTokenManager $tokenManager,
    ) {
        parent::__construct($fieldMapper);
    }

    /**
     * Get OAuth authorization URL
     */
    abstract protected function getOAuthBaseUrl(): string;

    /**
     * Get token exchange URL
     */
    abstract protected function getTokenUrl(): string;

    /**
     * Get client ID from config
     */
    abstract protected function getClientId(): string;

    /**
     * Get client secret from config
     */
    abstract protected function getClientSecret(): string;

    public function disconnect(FormIntegration $integration): void
    {
        if ($connection = $integration->connection) {
            $this->tokenManager->delete($connection);
            $integration->update(['connection_id' => null]);
        }

        $integration->update(['config' => []]);
    }

    public function requiresConnection(): bool
    {
        return true;
    }

    /**
     * This integration requires OAuth
     */
    public function requiresOAuth(): bool
    {
        return true;
    }

    /**
     * Get OAuth configuration
     *
     * @return array<string, mixed>
     */
    public function getOAuthConfig(): ?array
    {
        return [
            'provider' => $this->getKey(),
            'client_id' => $this->getClientId(),
            'client_secret' => $this->getClientSecret(),
            'authorization_url' => $this->getOAuthBaseUrl().'/auth',
            'token_url' => $this->getTokenUrl(),
            'scopes' => $this->getOAuthScopes(),
        ];
    }

    public function buildOAuthRedirectUrl(IntegrationConnection $connection): string
    {
        $oauthConfig = $this->getOAuthConfig();

        $callbackUrl = config('filaforms-integrations.oauth_callback_url')
            ?: route('filaforms.connections.oauth.callback');

        $params = [
            'client_id' => $oauthConfig['client_id'],
            'redirect_uri' => $callbackUrl,
            'response_type' => 'code',
            'scope' => implode(' ', $oauthConfig['scopes']),
            'access_type' => 'offline',
            'prompt' => 'consent select_account',
            'state' => $connection->id,
        ];

        return $oauthConfig['authorization_url'].'?'.http_build_query($params);
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeOAuthCode(string $code, IntegrationConnection $connection): array
    {
        $oauthConfig = $this->getOAuthConfig();

        $callbackUrl = config('filaforms-integrations.oauth_callback_url')
            ?: route('filaforms.connections.oauth.callback');

        $response = Http::asForm()->post($oauthConfig['token_url'], [
            'client_id' => $oauthConfig['client_id'],
            'client_secret' => $oauthConfig['client_secret'],
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $callbackUrl,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Token exchange failed: '.$response->body());
        }

        $tokens = $response->json();
        $this->tokenManager->store($connection, $tokens);

        return $tokens;
    }

    /**
     * Get authentication headers with OAuth token
     *
     * @return array<string, string>
     */
    public function getAuthHeaders(IntegrationConnection $connection): array
    {
        $token = $this->tokenManager->getValidToken($connection);

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Refresh OAuth token
     */
    public function refreshOAuthToken(IntegrationConnection $connection): string
    {
        $tokenData = $this->tokenManager->get($connection);

        if (! $tokenData instanceof OAuthTokenData || ! $tokenData->refreshToken) {
            throw new Exception('No refresh token available');
        }

        try {
            $response = Http::asForm()
                ->post($this->getTokenUrl(), [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $tokenData->refreshToken,
                    'client_id' => $this->getClientId(),
                    'client_secret' => $this->getClientSecret(),
                ]);

            if (! $response->successful()) {
                $connection->markError();

                throw new Exception('Token refresh failed: '.$response->body());
            }

            $newTokenData = $response->json();
            $this->tokenManager->store($connection, $newTokenData);

            return $newTokenData['access_token'];
        } catch (Exception $exception) {
            $connection->markError();

            throw $exception;
        }
    }

    /**
     * Hook called after a successful OAuth callback
     *
     * Override in subclasses to perform provider-specific post-callback logic
     * (e.g., scope validation, fetching account email).
     */
    public function afterOAuthCallback(IntegrationConnection $connection): void
    {
        // No-op by default
    }

    public function revokeConnection(IntegrationConnection $connection): void
    {
        $token = $connection->getAccessToken() ?? $connection->getRefreshToken();

        if (! $token) {
            return;
        }

        $revokeUrl = $this->getTokenRevokeUrl();

        if (! $revokeUrl) {
            return;
        }

        try {
            Http::asForm()->post($revokeUrl, ['token' => $token]);
        } catch (Exception $exception) {
            report($exception);
        }
    }

    /**
     * Get the provider's token revocation endpoint (RFC 7009).
     * Override in subclasses. Return null if provider doesn't support revocation.
     */
    protected function getTokenRevokeUrl(): ?string
    {
        return null;
    }

    /**
     * Validate connection by making a lightweight API call
     */
    public function validateConnection(IntegrationConnection $connection): bool
    {
        try {
            $token = $this->tokenManager->getValidToken($connection);

            return $token !== '' && $token !== '0';
        } catch (Exception $exception) {
            report($exception);

            return false;
        }
    }
}
