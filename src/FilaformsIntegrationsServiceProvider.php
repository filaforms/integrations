<?php

declare(strict_types=1);

namespace FilaForms\Integrations;

use BladeUI\Icons\Factory;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Filament\Widgets\IntegrationsWidget;
use FilaForms\Integrations\Integrations\Payments\Events\PaymentWebhookReceived;
use FilaForms\Integrations\Integrations\Payments\Listeners\UpdateSubmissionPaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use FilaForms\Integrations\Integrations\Payments\PaymentManager;
use FilaForms\Integrations\Integrations\Payments\PaymentReturnController;
use FilaForms\Integrations\Integrations\Webhook\Contracts\SignerInterface;
use FilaForms\Integrations\Integrations\Webhook\StandardWebhooksSigner;
use FilaForms\Integrations\Integrations\Webhook\WebhookUrlValidator;
use FilaForms\Integrations\Listeners\NotifyCircuitBreakerOpened;
use FilaForms\Integrations\Listeners\NotifyWebhookSubscriptions;
use FilaForms\Integrations\Listeners\TriggerIntegrations;
use FilaForms\Integrations\Livewire\IntegrationConnectionsList;
use FilaForms\Integrations\Livewire\IntegrationsManager;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Services\FieldMapper;
use FilaForms\Integrations\Services\IntegrationAutoDiscovery;
use FilaForms\Integrations\Services\IntegrationRegistry;
use FilaForms\Integrations\Services\OAuthTokenManager;
use FilaForms\Integrations\Services\PayloadFormatter;
use Harris21\Fuse\Events\CircuitBreakerOpened;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilaformsIntegrationsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filaforms-integrations')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations();
            })
            ->hasConfigFile()
            ->hasViews()
            ->hasRoutes(['webhooks', 'automations', 'web'])
            ->hasMigrations([
                'create_integration_tables',
                'create_webhook_subscriptions_table',
                'create_form_submission_payments_table',
                'add_webhook_subscription_to_integration_deliveries',
                'add_user_id_to_webhook_subscriptions_table',
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(IntegrationRegistry::class);
        $this->app->singleton(PaymentManager::class);

        // Register services as singletons
        $this->app->singleton(FieldMapper::class);
        $this->app->singleton(OAuthTokenManager::class);
        $this->app->singleton(PayloadFormatter::class);
        $this->app->singleton(IntegrationAutoDiscovery::class);

        // Register webhook services
        $this->app->singleton(WebhookUrlValidator::class);
        $this->app->singleton(SignerInterface::class, StandardWebhooksSigner::class);

        // Register custom icon set (flat structure for simplicity)
        $this->callAfterResolving(Factory::class, function (Factory $factory): void {
            $factory->add('integrations', [
                'path' => __DIR__.'/../resources/icons',
                'prefix' => 'int',
            ]);
        });
    }

    public function packageBooted(): void
    {
        $this->bootPassport();
        $this->registerDynamicRelationships();
        $this->registerEventListeners();
        $this->registerIntegrations();
        $this->bootPaymentProviders();
        $this->registerLivewireComponents();
    }

    protected function registerDynamicRelationships(): void
    {
        Form::resolveRelationUsing('integrations', function (Form $model) {
            return $model->hasMany(FormIntegration::class);
        });

        FormSubmission::resolveRelationUsing('payment', function (FormSubmission $model) {
            return $model->hasOne(Payment::class, 'form_submission_id');
        });
    }

    protected function registerEventListeners(): void
    {
        Event::listen(
            FormSubmitted::class,
            TriggerIntegrations::class
        );

        Event::listen(
            FormSubmitted::class,
            NotifyWebhookSubscriptions::class
        );

        Event::listen(
            PaymentWebhookReceived::class,
            UpdateSubmissionPaymentStatus::class,
        );

        Event::listen(
            CircuitBreakerOpened::class,
            NotifyCircuitBreakerOpened::class,
        );
    }

    protected function registerIntegrations(): void
    {
        if (! config('filaforms-integrations.auto_discover', true)) {
            return;
        }

        $registry = $this->app->make(IntegrationRegistry::class);
        $discovery = $this->app->make(IntegrationAutoDiscovery::class);

        $integrationsPath = __DIR__.'/Integrations';
        $namespace = 'FilaForms\\Integrations\\Integrations';

        $integrations = $discovery->discover($integrationsPath, $namespace);

        foreach ($integrations as $class) {
            $key = defined("{$class}::KEY") ? $class::KEY : null;

            if ($key && ! config("filaforms-integrations.integrations.{$key}.enabled", true)) {
                continue;
            }

            $registry->register($class);
        }
    }

    protected function bootPaymentProviders(): void
    {
        $manager = app(PaymentManager::class);

        $providers = config('filaforms-integrations.payments.providers', []);

        foreach ($providers as $key => $driverClass) {
            $manager->extend($key, fn () => app($driverClass));
        }

        $plugin = FilaFormsPlugin::get();

        foreach ($manager->available() as $key) {
            $driver = $manager->driver($key);

            $plugin?->registerFieldTypes([$driver->getFieldTypeClass()]);

            if (app()->bound('livewire')) {
                foreach ($driver->getLivewireComponents() as $alias => $class) {
                    Livewire::component($alias, $class);
                }
            }

            $route = $driver->getWebhookRoute();

            if ($route) {
                Route::post(
                    'filaforms/webhooks/'.$route->path,
                    [$route->controller, $route->method],
                )->name('filaforms.webhooks.'.$key);
            }
        }

        Route::middleware('web')
            ->get(
                'filaforms/payment/{provider}/return/{submission}',
                PaymentReturnController::class,
            )
            ->name('filaforms.payment.return');
    }

    protected function bootPassport(): void
    {
        Passport::tokensCan([
            'forms:read' => 'List forms, manage webhook subscriptions, and poll submissions',
        ]);

        Passport::authorizationView('filaforms-integrations::oauth.authorize');
    }

    protected function registerLivewireComponents(): void
    {
        if (! app()->bound('livewire')) {
            return;
        }

        Livewire::component('filaforms-integrations.filament.widgets.integrations-widget', IntegrationsWidget::class);
        Livewire::component('filaforms-integrations.connections-list', IntegrationConnectionsList::class);
        Livewire::component('filaforms-integrations.integrations-manager', IntegrationsManager::class);
    }
}
