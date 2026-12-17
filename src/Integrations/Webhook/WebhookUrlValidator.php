<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook;

/**
 * Validates webhook URLs to prevent SSRF attacks
 *
 * Blocks requests to internal/private IP addresses and localhost.
 */
class WebhookUrlValidator
{
    /**
     * Regex patterns for blocked URLs
     *
     * @var array<string>
     */
    private array $blockedPatterns = [
        '/^https?:\/\/localhost/i',
        '/^https?:\/\/127\./i',
        '/^https?:\/\/0\./i',
        '/^https?:\/\/10\./i',
        '/^https?:\/\/172\.(1[6-9]|2[0-9]|3[0-1])\./i',
        '/^https?:\/\/192\.168\./i',
        '/^https?:\/\/169\.254\./i', // Link-local
        '/^https?:\/\/\[::1\]/i', // IPv6 localhost
        '/^https?:\/\/\[fe80:/i', // IPv6 link-local
        '/^https?:\/\/\[fc/i', // IPv6 unique local
        '/^https?:\/\/\[fd/i', // IPv6 unique local
    ];

    /**
     * Validate a webhook URL
     *
     * @return array{valid: bool, error: string|null}
     */
    public function validate(string $url): array
    {
        // Must be a valid URL
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return ['valid' => false, 'error' => 'Invalid URL format'];
        }

        // Must use HTTPS (except in local development)
        $parsedUrl = parse_url($url);
        $scheme = $parsedUrl['scheme'] ?? '';

        if ($scheme !== 'https' && ! app()->environment('local', 'testing')) {
            return ['valid' => false, 'error' => 'URL must use HTTPS'];
        }

        // Check against blocked patterns
        foreach ($this->blockedPatterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return ['valid' => false, 'error' => 'URL points to a blocked address'];
            }
        }

        $host = trim($parsedUrl['host'] ?? '', '[]');
        if ($host === '') {
            return ['valid' => false, 'error' => 'URL must have a valid host'];
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : $this->resolveAddresses($host);

        if ($addresses === []) {
            return ['valid' => false, 'error' => 'URL host could not be resolved'];
        }

        foreach ($addresses as $address) {
            if ($this->isPrivateIp($address)) {
                return ['valid' => false, 'error' => 'URL resolves to a private IP address'];
            }
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * @return array<string>
     */
    protected function resolveAddresses(string $host): array
    {
        $ipv4 = gethostbynamel($host) ?: [];
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return [...$ipv4, ...$ipv6];
    }

    /**
     * Check if a URL is valid (simple boolean check)
     */
    public function isValid(string $url): bool
    {
        return $this->validate($url)['valid'];
    }

    /**
     * Check if an IP address is private/internal
     */
    private function isPrivateIp(string $ip): bool
    {
        // Use PHP's built-in filter to check for private ranges
        $filtered = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        // If filter returns false, the IP is private or reserved
        return $filtered === false;
    }

    /**
     * Get all blocked patterns (for testing/debugging)
     *
     * @return array<string>
     */
    public function getBlockedPatterns(): array
    {
        return $this->blockedPatterns;
    }
}
