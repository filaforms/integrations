<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Contracts;

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Filament\Schemas\Components\Component;

/**
 * Contract for all integration implementations
 *
 * Each integration type (webhook, Slack, Zapier, etc.) implements this interface
 * to define how it handles form events.
 */
interface IntegrationInterface
{
    public function getKey(): string;

    public function getName(): string;

    public function getDescription(): string;

    public function getIcon(): string;

    public function getCategory(): IntegrationCategory;

    /**
     * @return array<IntegrationEvent>
     */
    public function getSupportedEvents(): array;

    /**
     * @param  array<string, mixed>  $context
     * @return array<Component>
     */
    public function getConfigSchema(array $context = []): array;

    /**
     * @return array<string, mixed>
     */
    public function getDefaultConfig(): array;

    public function requiresOAuth(): bool;

    public function requiresConnection(): bool;

    /**
     * @return array{
     *     provider: string,
     *     client_id: string,
     *     client_secret: string,
     *     authorization_url: string,
     *     token_url: string,
     *     scopes: array<string>
     * }|null
     */
    public function getOAuthConfig(): ?array;

    /**
     * @param  array<string, mixed>  $config
     */
    public function validateConfig(array $config): bool;

    public function disconnect(FormIntegration $integration): void;

    public function revokeConnection(IntegrationConnection $connection): void;

    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData;

    public function test(FormIntegration $integration): IntegrationResultData;

    /**
     * Returns a summary string for a configured integration instance.
     * Example: webhook URL, linked spreadsheet name, connected account info.
     */
    public function getInstanceSummary(FormIntegration $integration): ?string;

    /**
     * Check if the form has the required fields/capabilities for this integration.
     */
    public function canProcessForm(Form $form): bool;
}
