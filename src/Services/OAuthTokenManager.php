<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

use Carbon\Carbon;
use Exception;
use FilaForms\Integrations\Contracts\ApiWriteIntegrationInterface;
use FilaForms\Integrations\Data\OAuthTokenData;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Models\IntegrationConnection;

/**
 * Service for managing OAuth token lifecycle
 *
 * Handles storage, retrieval, refresh, and validation of OAuth tokens
 * stored on IntegrationConnection credentials.
 */
class OAuthTokenManager
{
    public function __construct(
        protected IntegrationRegistry $registry,
    ) {}

    /**
     * Store OAuth token data on the connection
     *
     * @param  array<string, mixed>  $tokenData  Raw OAuth token response from provider
     */
    public function store(IntegrationConnection $connection, array $tokenData): void
    {
        $expiresAt = isset($tokenData['expires_in'])
            ? Carbon::now()->addSeconds((int) $tokenData['expires_in'])
            : null;

        $connection->update([
            'credentials' => [
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? $connection->getRefreshToken(),
                'token_type' => $tokenData['token_type'] ?? 'Bearer',
                'scope' => $tokenData['scope'] ?? null,
            ],
            'scopes' => $this->parseScopes($tokenData['scope'] ?? null),
            'expires_at' => $expiresAt,
            'status' => ConnectionStatus::Connected,
        ]);
    }

    /**
     * Get a valid access token, auto-refreshing if expired or expiring within 5 minutes
     *
     * @throws Exception if no token exists or refresh fails
     */
    public function getValidToken(IntegrationConnection $connection): string
    {
        $accessToken = $connection->getAccessToken();

        throw_if(! $accessToken, Exception::class, 'No OAuth token found for connection');

        if ($connection->isExpired() || $connection->willExpireWithin(5)) {
            return $this->refresh($connection);
        }

        return $accessToken;
    }

    /**
     * Refresh an OAuth token via the integration implementation
     *
     * @throws Exception if refresh fails
     */
    public function refresh(IntegrationConnection $connection): string
    {
        throw_unless(
            $connection->getRefreshToken(),
            Exception::class,
            'No refresh token available'
        );

        $integrationImpl = $this->registry->get($connection->provider);

        if (! $integrationImpl instanceof ApiWriteIntegrationInterface) {
            throw new Exception('Integration does not support OAuth');
        }

        return $integrationImpl->refreshOAuthToken($connection);
    }

    /**
     * Delete credentials and mark connection as expired
     */
    public function delete(IntegrationConnection $connection): void
    {
        $connection->update([
            'credentials' => null,
            'status' => ConnectionStatus::Expired,
        ]);
    }

    /**
     * Get OAuth token data from connection credentials
     */
    public function get(IntegrationConnection $connection): ?OAuthTokenData
    {
        $accessToken = $connection->getAccessToken();

        if (! $accessToken) {
            return null;
        }

        return new OAuthTokenData(
            accessToken: $accessToken,
            refreshToken: $connection->getRefreshToken(),
            expiresAt: $connection->expires_at,
            scopes: $connection->scopes ?? [],
        );
    }

    /**
     * Check if a connection has a valid OAuth token
     */
    public function hasValidToken(IntegrationConnection $connection): bool
    {
        if (! $connection->getAccessToken()) {
            return false;
        }

        return ! $connection->isExpired();
    }

    /**
     * Parse scope string into array
     *
     * @return array<string>
     */
    private function parseScopes(?string $scopes): array
    {
        if (! $scopes) {
            return [];
        }

        // Handle both space-separated and comma-separated scopes
        if (str_contains($scopes, ',')) {
            return array_map('trim', explode(',', $scopes));
        }

        return array_filter(explode(' ', $scopes));
    }
}
