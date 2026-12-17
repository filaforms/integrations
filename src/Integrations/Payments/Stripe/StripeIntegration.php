<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use Exception;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Integrations\Payments\Stripe\Data\StripeConnectConfigData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Log;

class StripeIntegration implements IntegrationInterface
{
    public const KEY = 'stripe';

    public function getKey(): string
    {
        return static::KEY;
    }

    public function getName(): string
    {
        return 'Stripe';
    }

    public function getDescription(): string
    {
        return "Accept payments online with Stripe's secure checkout experience";
    }

    public function getIcon(): string
    {
        return 'int-stripe';
    }

    public function getCategory(): IntegrationCategory
    {
        return IntegrationCategory::PAYMENT;
    }

    public function getSupportedEvents(): array
    {
        return [
            IntegrationEvent::SUBMISSION_CREATED,
            IntegrationEvent::PAYMENT_SUCCEEDED,
            IntegrationEvent::PAYMENT_FAILED,
            IntegrationEvent::PAYMENT_REFUNDED,
        ];
    }

    public function getConfigSchema(array $context = []): array
    {
        $currencies = $this->getSupportedCurrencies();

        return [
            Select::make('default_currency')
                ->label('Default Currency')
                ->options(array_combine($currencies, $currencies))
                ->default('USD')
                ->required()
                ->searchable()
                ->columnSpanFull(),
        ];
    }

    public function disconnect(FormIntegration $integration): void
    {
        $integration->update(['config' => []]);
    }

    public function revokeConnection(IntegrationConnection $connection): void {}

    public function getDefaultConfig(): array
    {
        return [];
    }

    public function requiresConnection(): bool
    {
        return true;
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
        return ! empty($config['stripe_account_id']);
    }

    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData
    {
        try {
            $config = $this->resolveConfig($integration);

            if (! $config->isConnected) {
                return IntegrationResultData::failure(
                    error: 'Stripe account not connected',
                    errorCode: 'NOT_CONNECTED',
                );
            }

            Log::info('Stripe Connect integration triggered', [
                'form_id' => $event->formId,
                'submission_id' => $event->submissionId,
                'connected_account' => $config->stripeAccountId,
            ]);

            return IntegrationResultData::success(
                statusCode: 200,
                response: [
                    'message' => 'Stripe Connect payment integration ready',
                    'connected_account' => $config->stripeAccountId,
                ],
            );
        } catch (Exception $exception) {
            Log::error('Stripe Connect integration failed', [
                'error' => $exception->getMessage(),
                'submission_id' => $event->submissionId,
            ]);

            return IntegrationResultData::failure(
                error: $exception->getMessage(),
                errorCode: 'STRIPE_CONNECT_ERROR',
            );
        }
    }

    public function test(FormIntegration $integration): IntegrationResultData
    {
        try {
            $config = $this->resolveConfig($integration);

            if (! $config->isConnected || ($config->stripeAccountId === '' || $config->stripeAccountId === '0')) {
                return IntegrationResultData::failure(
                    error: 'Stripe account not connected. Click "Connect with Stripe" to get started.',
                    errorCode: 'NOT_CONNECTED',
                );
            }

            return IntegrationResultData::success(
                statusCode: 200,
                response: [
                    'message' => 'Stripe Connect account verified',
                    'connected_account' => $config->stripeAccountId,
                    'currency' => $config->defaultCurrency,
                ],
            );
        } catch (Exception $exception) {
            return IntegrationResultData::failure(
                error: $exception->getMessage(),
                errorCode: 'TEST_FAILED',
            );
        }
    }

    public static function resolveConfig(FormIntegration $integration): StripeConnectConfigData
    {
        $integration->loadMissing('connection');
        $connection = $integration->connection;

        $config = array_merge($integration->config ?? [], [
            'stripe_account_id' => $connection?->credentials['stripe_account_id'] ?? null,
            'stripe_account_name' => $connection?->credentials['stripe_account_name'] ?? '',
            'stripe_account_email' => $connection?->credentials['stripe_account_email'] ?? '',
            'is_connected' => $connection?->status === ConnectionStatus::Connected,
        ]);

        return StripeConnectConfigData::from($config);
    }

    public function getInstanceSummary(FormIntegration $integration): ?string
    {
        $config = self::resolveConfig($integration);
        $name = $config->stripeAccountName ?: null;
        $email = $config->stripeAccountEmail ?: null;

        if ($name && $email) {
            return e("{$name} ({$email})");
        }

        return $name ? e($name) : ($email ? e($email) : null);
    }

    public function canProcessForm(Form $form): bool
    {
        return $form->getFormSchema()
            ->getAllFields()
            ->toCollection()
            ->contains('type', 'stripe_payment');
    }

    /** @return array<string> */
    private function getSupportedCurrencies(): array
    {
        return [
            'USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY', 'CNY', 'CHF',
            'SEK', 'NZD', 'MXN', 'SGD', 'HKD', 'NOK', 'KRW', 'TRY',
            'INR', 'BRL', 'ZAR', 'DKK', 'PLN', 'THB', 'IDR', 'MYR',
        ];
    }
}
