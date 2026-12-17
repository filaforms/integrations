<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Contracts;

/**
 * Marker interface for integrations configured on external platforms.
 *
 * These integrations show as info cards (no config slide-over).
 * They display subscription count and a link to the external dashboard.
 */
interface ExternalIntegrationInterface extends IntegrationInterface
{
    public function getExternalUrl(): string;

    public function getSubscriptionCount(string $formId): int;
}
