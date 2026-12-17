<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Actions;

use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Services\IntegrationRegistry;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class TestWebhookAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'test_webhook';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Test')
            ->icon('heroicon-o-play')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Test Webhook')
            ->modalDescription('This will send a test payload to the webhook URL. Make sure your endpoint is ready to receive it.')
            ->modalSubmitActionLabel('Send Test')
            ->action(function (FormIntegration $record): void {
                $registry = app(IntegrationRegistry::class);
                $integration = $registry->get($record->integration_key);

                if (! $integration) {
                    Notification::make()
                        ->title('Test Failed')
                        ->body('Unknown integration type: '.$record->integration_key)
                        ->danger()
                        ->send();

                    return;
                }

                $result = $integration->test($record);

                if ($result->success) {
                    Notification::make()
                        ->title('Test Successful')
                        ->body('Webhook responded with status '.$result->statusCode)
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Test Failed')
                        ->body($result->error ?? 'Unknown error')
                        ->danger()
                        ->send();
                }
            });
    }
}
