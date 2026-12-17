<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook;

use FilaForms\Integrations\Integrations\Webhook\Contracts\SignerInterface;
use Illuminate\Support\Str;

/**
 * Generates and verifies Standard Webhooks compliant signatures
 *
 * @see https://github.com/standard-webhooks/standard-webhooks
 */
class StandardWebhooksSigner implements SignerInterface
{
    private const SIGNATURE_VERSION = 'v1';

    private const SECRET_PREFIX = 'whsec_';

    /**
     * Sign a webhook payload following Standard Webhooks specification
     *
     * @param  string  $messageId  Unique message identifier (e.g., msg_xxx)
     * @param  int  $timestamp  Unix timestamp in seconds
     * @param  string  $payload  JSON payload string
     * @param  string  $secret  Webhook secret (with or without whsec_ prefix)
     * @return string Versioned signature (e.g., v1,base64signature)
     */
    public function sign(string $messageId, int $timestamp, string $payload, string $secret): string
    {
        $secretBytes = $this->getSecretBytes($secret);

        // Construct the signed content per spec: {msg_id}.{timestamp}.{payload}
        $signedContent = sprintf('%s.%d.%s', $messageId, $timestamp, $payload);

        // Generate HMAC-SHA256 signature
        $signature = hash_hmac('sha256', $signedContent, $secretBytes, true);

        // Return versioned, base64-encoded signature
        return self::SIGNATURE_VERSION.','.base64_encode($signature);
    }

    /**
     * Verify a webhook signature
     *
     * @param  string  $messageId  The webhook-id header value
     * @param  int  $timestamp  The webhook-timestamp header value
     * @param  string  $payload  The raw request body
     * @param  string  $signature  The webhook-signature header value
     * @param  string  $secret  The webhook secret
     * @return bool True if signature is valid
     */
    public function verify(string $messageId, int $timestamp, string $payload, string $signature, string $secret): bool
    {
        // Parse signature version and value
        $parts = explode(',', $signature, 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$version, $receivedSignature] = $parts;

        if ($version !== self::SIGNATURE_VERSION) {
            return false;
        }

        // Regenerate expected signature
        $expectedSignature = $this->sign($messageId, $timestamp, $payload, $secret);

        // Constant-time comparison to prevent timing attacks
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Generate a new webhook secret
     *
     * @return string Secret with whsec_ prefix (e.g., whsec_base64string)
     */
    public function generateSecret(): string
    {
        // 32 bytes = 256 bits of entropy
        $randomBytes = random_bytes(32);

        return self::SECRET_PREFIX.base64_encode($randomBytes);
    }

    /**
     * Generate a unique message ID
     *
     * @return string Message ID with msg_ prefix
     */
    public function generateMessageId(): string
    {
        return 'msg_'.Str::ulid();
    }

    /**
     * Get the raw secret bytes, handling the whsec_ prefix
     */
    private function getSecretBytes(string $secret): string
    {
        // If secret has the whsec_ prefix, decode the base64 portion
        if (str_starts_with($secret, self::SECRET_PREFIX)) {
            $encoded = substr($secret, strlen(self::SECRET_PREFIX));

            return base64_decode($encoded, true) ?: $secret;
        }

        // Otherwise use secret as-is (for backwards compatibility)
        return $secret;
    }

    /**
     * Get the header name for the signature
     */
    public function getSignatureHeaderName(): string
    {
        return 'webhook-signature';
    }

    /**
     * Get the header name for the message ID
     */
    public function getMessageIdHeaderName(): string
    {
        return 'webhook-id';
    }

    /**
     * Get the header name for the timestamp
     */
    public function getTimestampHeaderName(): string
    {
        return 'webhook-timestamp';
    }
}
