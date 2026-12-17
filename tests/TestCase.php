<?php

namespace FilaForms\Integrations\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use FilaForms\Core\FilaFormsServiceProvider;
use FilaForms\Integrations\FilaformsIntegrationsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\Sluggable\SluggableServiceProvider;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            if ($modelName === User::class) {
                return UserFactory::class;
            }

            return 'FilaForms\\Integrations\\Database\\Factories\\'.class_basename($modelName).'Factory';
        });
    }

    protected function getPackageProviders($app)
    {
        return [
            LaravelDataServiceProvider::class,
            SluggableServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            LivewireServiceProvider::class,
            FilaFormsServiceProvider::class,
            FilaformsIntegrationsServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        config()->set('database.default', 'testing');
        config()->set('auth.providers.users.model', User::class);
        config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // Enable all integrations for tests
        foreach (config('filaforms-integrations.integrations', []) as $key => $settings) {
            config()->set("filaforms-integrations.integrations.{$key}.enabled", true);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $coreMigrationsPath = dirname((new \ReflectionClass(FilaFormsServiceProvider::class))->getFileName(), 2).'/database/migrations';
        $this->runMigration($coreMigrationsPath.'/create_fila_forms_table.php');

        $migrationsPath = __DIR__.'/../database/migrations';
        $this->runMigration($migrationsPath.'/create_integration_tables.php');
        $this->runMigration($migrationsPath.'/create_webhook_subscriptions_table.php');
        $this->runMigration($migrationsPath.'/add_webhook_subscription_to_integration_deliveries.php');
        $this->runMigration($migrationsPath.'/create_form_submission_payments_table.php');
        $this->runMigration($migrationsPath.'/add_user_id_to_webhook_subscriptions_table.php');
    }

    private function runMigration(string $path): void
    {
        if (file_exists($path)) {
            (include $path)->up();
        }
    }
}
