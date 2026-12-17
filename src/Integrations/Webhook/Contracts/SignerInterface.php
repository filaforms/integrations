<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook\Contracts;

/**
 * Interface for webhook signing strategies
 *
 * Allows pluggable signing implementations beyond Standard Webhooks.
 */
interface SignerInterface
{
    /**
     * Generate signature for the webhook payload
     */
    public function sign(string $messageId, int $timestamp, string $payload, string $secret): string;

    /**
     * Verify a webhook signature
     */
    public function verify(string $messageId, int $timestamp, string $payload, string $signature, string $secret): bool;

    /**
     * Get the header name for the signature
     */
    public function getSignatureHeaderName(): string;

    /**
     * Get the header name for the message ID
     */
    public function getMessageIdHeaderName(): string;

    /**
     * Get the header name for the timestamp
     */
    public function getTimestampHeaderName(): string;
}
