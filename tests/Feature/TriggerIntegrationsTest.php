<?php

declare(strict_types=1);

use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Database\Factories\FormFactory;
use FilaForms\Core\Database\Factories\FormSubmissionFactory;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Jobs\ProcessIntegrationJob;
use FilaForms\Integrations\Listeners\TriggerIntegrations;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Illuminate\Support\Facades\Bus;
use Workbench\App\Models\User;

beforeEach(function (): void {
    Bus::fake([ProcessIntegrationJob::class]);

    $this->form = createFormWithSchema();
    $this->submission = FormSubmissionFactory::new()->create(['form_id' => $this->form->id]);
});

function createFormWithSchema(string $fieldType = 'text'): Form
{
    $schema = FormSchemaData::from([
        'sections' => [
            [
                'name' => 'Section 1',
                'code' => 'section_1',
                'active' => true,
                'fields' => [
                    [
                        'id' => 'fld_'.str()->random(8),
                        'code' => "{$fieldType}_field",
                        'type' => $fieldType,
                        'label' => ucfirst($fieldType).' Field',
                        'description' => null,
                        'placeholder' => null,
                        'settings' => [],
                        'validationRules' => [],
                        'options' => [],
                        'active' => true,
                        'sortOrder' => 0,
                    ],
                ],
            ],
        ],
    ]);

    return FormFactory::new()->create(['form_schema' => $schema]);
}

function createConnection(string $provider, ConnectionStatus $status, array $credentials = []): IntegrationConnection
{
    return IntegrationConnection::create([
        'user_id' => User::factory()->create()->id,
        'provider' => $provider,
        'label' => ucfirst(str_replace('_', ' ', $provider)).' Account',
        'status' => $status,
        'credentials' => $credentials ?: null,
    ]);
}

function triggerListener(Form $form, FormSubmission $submission): void
{
    app(TriggerIntegrations::class)
        ->handle(new FormSubmitted($form, $submission));
}

describe('webhook integration (no connection required)', function (): void {
    it('dispatches job for active webhook integration', function (): void {
        FormIntegration::factory()
            ->forIntegration('webhook')
            ->withConfig(['url' => 'https://example.com/hook'])
            ->create(['form_id' => $this->form->id]);

        triggerListener($this->form, $this->submission);

        Bus::assertDispatched(ProcessIntegrationJob::class);
    });

    it('does not dispatch job for inactive integration', function (): void {
        FormIntegration::factory()
            ->forIntegration('webhook')
            ->inactive()
            ->create(['form_id' => $this->form->id]);

        triggerListener($this->form, $this->submission);

        Bus::assertNotDispatched(ProcessIntegrationJob::class);
    });
});

describe('connection health guard', function (): void {
    it('does not dispatch job when connection status is unhealthy', function (ConnectionStatus $status): void {
        $connection = createConnection('google_sheets', $status);

        FormIntegration::factory()
            ->forIntegration('google_sheets')
            ->create([
                'form_id' => $this->form->id,
                'connection_id' => $connection->id,
            ]);

        triggerListener($this->form, $this->submission);

        Bus::assertNotDispatched(ProcessIntegrationJob::class);
    })->with([
        'expired' => ConnectionStatus::Expired,
        'error' => ConnectionStatus::Error,
    ]);

    it('dispatches job when connection is healthy', function (): void {
        $connection = createConnection('google_sheets', ConnectionStatus::Connected);

        FormIntegration::factory()
            ->forIntegration('google_sheets')
            ->create([
                'form_id' => $this->form->id,
                'connection_id' => $connection->id,
            ]);

        triggerListener($this->form, $this->submission);

        Bus::assertDispatched(ProcessIntegrationJob::class);
    });

    it('does not dispatch job when no connection is configured for integration that requires one', function (): void {
        FormIntegration::factory()
            ->forIntegration('google_sheets')
            ->create([
                'form_id' => $this->form->id,
                'connection_id' => null,
            ]);

        triggerListener($this->form, $this->submission);

        Bus::assertNotDispatched(ProcessIntegrationJob::class);
    });
});

describe('capability guard (stripe)', function (): void {
    it('does not dispatch job for stripe integration when form has no payment field', function (): void {
        $connection = createConnection('stripe', ConnectionStatus::Connected, ['stripe_account_id' => 'acct_test']);

        FormIntegration::factory()
            ->forIntegration('stripe')
            ->create([
                'form_id' => $this->form->id,
                'connection_id' => $connection->id,
            ]);

        triggerListener($this->form, $this->submission);

        Bus::assertNotDispatched(ProcessIntegrationJob::class);
    });

    it('dispatches job for stripe integration when form has payment field', function (): void {
        $form = createFormWithSchema('stripe_payment');
        $submission = FormSubmissionFactory::new()->create(['form_id' => $form->id]);
        $connection = createConnection('stripe', ConnectionStatus::Connected, ['stripe_account_id' => 'acct_test']);

        FormIntegration::factory()
            ->forIntegration('stripe')
            ->create([
                'form_id' => $form->id,
                'connection_id' => $connection->id,
            ]);

        triggerListener($form, $submission);

        Bus::assertDispatched(ProcessIntegrationJob::class);
    });
});

describe('external integration exclusion', function (): void {
    it('does not dispatch job for external integrations like zapier', function (): void {
        FormIntegration::factory()
            ->forIntegration('zapier')
            ->create(['form_id' => $this->form->id]);

        triggerListener($this->form, $this->submission);

        Bus::assertNotDispatched(ProcessIntegrationJob::class);
    });
});

describe('multiple integrations on same form', function (): void {
    it('only dispatches jobs for integrations that pass all guards', function (): void {
        // Should dispatch: active webhook, no connection required
        FormIntegration::factory()
            ->forIntegration('webhook')
            ->withConfig(['url' => 'https://example.com/hook'])
            ->create(['form_id' => $this->form->id, 'position' => 0]);

        // Should NOT dispatch: stripe without payment field
        $stripeConnection = createConnection('stripe', ConnectionStatus::Connected, ['stripe_account_id' => 'acct_test']);
        FormIntegration::factory()
            ->forIntegration('stripe')
            ->create(['form_id' => $this->form->id, 'connection_id' => $stripeConnection->id, 'position' => 1]);

        // Should NOT dispatch: google sheets with expired connection
        $expiredConnection = createConnection('google_sheets', ConnectionStatus::Expired);
        FormIntegration::factory()
            ->forIntegration('google_sheets')
            ->create(['form_id' => $this->form->id, 'connection_id' => $expiredConnection->id, 'position' => 2]);

        triggerListener($this->form, $this->submission);

        Bus::assertDispatchedTimes(ProcessIntegrationJob::class, 1);
        Bus::assertDispatched(ProcessIntegrationJob::class, function (ProcessIntegrationJob $job): bool {
            return $job->integration->integration_key === 'webhook';
        });
    });
});
