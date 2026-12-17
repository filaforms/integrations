<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook\Filament;

use FilaForms\Integrations\Integrations\Webhook\WebhookIntegration;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationDelivery;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;

class WebhookStatusField extends Field
{
    protected string $view = 'filaforms-integrations::forms.components.webhook-status-field';

    protected ?string $integrationId = null;

    protected ?string $formId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(false);

        $this->registerActions([
            fn (WebhookStatusField $component): Action => Action::make('sendTest')
                ->label('Send Test')
                ->icon('heroicon-o-paper-airplane')
                ->size('sm')
                ->color('gray')
                ->action(function (WebhookStatusField $component, Get $get): void {
                    $currentUrl = $get('url');

                    if (! $currentUrl) {
                        Notification::make()
                            ->danger()
                            ->title('No URL provided')
                            ->send();

                        return;
                    }

                    $integration = FormIntegration::find($component->getIntegrationId());

                    if ($integration) {
                        $config = $integration->config;
                        $config['url'] = $currentUrl;
                        $integration->config = $config;
                    } else {
                        $integration = new FormIntegration([
                            'form_id' => $component->getFormId(),
                            'integration_key' => WebhookIntegration::KEY,
                            'config' => ['url' => $currentUrl],
                        ]);
                    }

                    $handler = app(WebhookIntegration::class);
                    $result = $handler->test($integration);

                    if ($result->success) {
                        Notification::make()
                            ->success()
                            ->title('Test Successful')
                            ->body('HTTP '.$result->statusCode)
                            ->send();
                    } else {
                        Notification::make()
                            ->danger()
                            ->title('Test Failed')
                            ->body($result->error)
                            ->send();
                    }
                }),
        ]);
    }

    public function integrationId(?string $integrationId): static
    {
        $this->integrationId = $integrationId;

        return $this;
    }

    public function getIntegrationId(): ?string
    {
        return $this->integrationId;
    }

    public function formId(?string $formId): static
    {
        $this->formId = $formId;

        return $this;
    }

    public function getFormId(): ?string
    {
        return $this->formId;
    }

    public function getLatestDelivery(): ?IntegrationDelivery
    {
        if (! $this->integrationId) {
            return null;
        }

        return FormIntegration::find($this->integrationId)?->latestDelivery;
    }

    public function getWebhookUrl(): ?string
    {
        if (! $this->integrationId) {
            return null;
        }

        return FormIntegration::find($this->integrationId)?->config['url'] ?? null;
    }
}
