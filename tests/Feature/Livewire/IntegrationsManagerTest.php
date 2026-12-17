<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Livewire\IntegrationsManager;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationDelivery;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Workbench\App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->otherUser = User::factory()->create();

    $this->form = Form::factory()->create(['user_id' => $this->user->id]);
    $this->otherForm = Form::factory()->create(['user_id' => $this->otherUser->id]);

    $this->otherIntegration = FormIntegration::factory()
        ->forIntegration('webhook')
        ->withConfig(['url' => 'https://example.com/victim', 'secret' => 'whsec_victim'])
        ->create(['form_id' => $this->otherForm->id, 'name' => 'Victim Hook']);

    $this->actingAs($this->user);
});

it('renders for a form the user owns', function (): void {
    Livewire::test(IntegrationsManager::class, ['formId' => $this->form->id])
        ->assertOk();
});

it('refuses a form the user does not own', function (): void {
    Livewire::test(IntegrationsManager::class, ['formId' => $this->otherForm->id])
        ->assertForbidden();
});

it('refuses a client change of the form id', function (): void {
    expect(fn () => Livewire::test(IntegrationsManager::class, ['formId' => $this->form->id])
        ->set('formId', $this->otherForm->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('does not open another form integration for editing', function (): void {
    Livewire::test(IntegrationsManager::class, ['formId' => $this->form->id])
        ->mountAction('editIntegrationAction', ['integration_id' => $this->otherIntegration->id])
        ->assertNotFound();
});

it('does not open the delivery log of another form integration', function (): void {
    Livewire::test(IntegrationsManager::class, ['formId' => $this->form->id])
        ->mountAction('viewDeliveriesAction', ['integration_id' => $this->otherIntegration->id])
        ->assertNotFound();
});

it('opens the delivery log of its own form integration', function (): void {
    $integration = FormIntegration::factory()
        ->forIntegration('webhook')
        ->withConfig(['url' => 'https://example.com/hook'])
        ->create(['form_id' => $this->form->id]);

    IntegrationDelivery::create([
        'form_integration_id' => $integration->id,
        'event_type' => 'submission.created',
        'status' => 'failed',
        'error_message' => 'own delivery detail',
    ]);

    Livewire::test(IntegrationsManager::class, ['formId' => $this->form->id])
        ->mountAction('viewDeliveriesAction', ['integration_id' => $integration->id])
        ->assertMountedActionModalSee('own delivery detail');
});
