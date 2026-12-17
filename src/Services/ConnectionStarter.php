<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

use Exception;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Integrations\Payments\Stripe\Http\StripeConnectController;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripeIntegration;
use FilaForms\Integrations\Integrations\Shared\GenericOAuthIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class ConnectionStarter
{
    /**
     * @return array{url: string, type: string}|null
     */
    public static function start(string $integrationKey): ?array
    {
        $registry = app(IntegrationRegistry::class);
        $integration = $registry->get($integrationKey);

        if (! $integration?->requiresConnection()) {
            Notification::make()
                ->warning()
                ->title('This integration does not require a connection')
                ->send();

            return null;
        }

        IntegrationConnection::query()
            ->forCurrentUser()
            ->where('provider', $integrationKey)
            ->where('status', ConnectionStatus::Pending)
            ->delete();

        $connection = IntegrationConnection::create([
            'user_id' => Auth::id(),
            'provider' => $integrationKey,
            'label' => $integration->getName(),
            'status' => ConnectionStatus::Pending,
        ]);

        if ($integration instanceof GenericOAuthIntegration) {
            return [
                'url' => $integration->buildOAuthRedirectUrl($connection),
                'type' => 'oauth',
            ];
        }

        if ($integrationKey === StripeIntegration::KEY) {
            try {
                $response = app(StripeConnectController::class)
                    ->connectFromConnection($connection);

                $data = json_decode($response->getContent(), true);

                if ($data['url'] ?? null) {
                    return [
                        'url' => $data['url'],
                        'type' => StripeIntegration::KEY,
                    ];
                }

                Notification::make()
                    ->danger()
                    ->title('Failed to start Stripe onboarding')
                    ->body($data['error'] ?? 'Please try again.')
                    ->send();
            } catch (Exception $exception) {
                report($exception);

                Notification::make()
                    ->danger()
                    ->title('Failed to start Stripe onboarding')
                    ->body('Please try again.')
                    ->send();
            }
        }

        return null;
    }

    public static function openPopup(object $livewire, string $integrationKey): void
    {
        $result = self::start($integrationKey);

        if ($result) {
            $livewire->js(sprintf(
                "window.open('%s', '%s', 'width=600,height=700')",
                $result['url'],
                $result['type'],
            ));
        }
    }
}
