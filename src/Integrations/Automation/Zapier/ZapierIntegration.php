<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Automation\Zapier;

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Contracts\ExternalIntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Models\WebhookSubscription;

class ZapierIntegration implements ExternalIntegrationInterface
{
    public const KEY = 'zapier';

    public function getKey(): string
    {
        return static::KEY;
    }

    public function getName(): string
    {
        return 'Zapier';
    }

    public function getDescription(): string
    {
        return 'Connect to 7,000+ apps via Zapier';
    }

    public function getIcon(): string
    {
        return 'int-zapier';
    }

    public function getCategory(): IntegrationCategory
    {
        return IntegrationCategory::AUTOMATION;
    }

    public function getSupportedEvents(): array
    {
        return [IntegrationEvent::SUBMISSION_CREATED];
    }

    public function getConfigSchema(array $context = []): array
    {
        return [];
    }

    public function getDefaultConfig(): array
    {
        return [];
    }

    public function requiresConnection(): bool
    {
        return false;
    }

    public function requiresOAuth(): bool
    {
        return false;
    }

    public function getOAuthConfig(): ?array
    {
        return null;
    }

    public function validateConfig(array $config): bool
    {
        return true;
    }

    public function disconnect(FormIntegration $integration): void {}

    public function revokeConnection(IntegrationConnection $connection): void {}

    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData
    {
        return IntegrationResultData::success(
            statusCode: 200,
            response: ['message' => 'Handled via webhook subscriptions'],
        );
    }

    public function test(FormIntegration $integration): IntegrationResultData
    {
        return IntegrationResultData::success(
            statusCode: 200,
            response: ['message' => 'External integration'],
        );
    }

    public function getInstanceSummary(FormIntegration $integration): ?string
    {
        return null;
    }

    public function canProcessForm(Form $form): bool
    {
        return true;
    }

    public function getExternalUrl(): string
    {
        return 'https://zapier.com/app/zaps';
    }

    public function getSubscriptionCount(string $formId): int
    {
        return WebhookSubscription::where('form_id', $formId)
            ->where('platform', AutomationPlatform::Zapier)
            ->count();
    }
}
