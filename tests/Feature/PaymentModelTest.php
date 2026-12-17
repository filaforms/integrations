<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;

beforeEach(function (): void {
    $this->form = Form::factory()->create();
    $this->submission = FormSubmission::factory()->create(['form_id' => $this->form->id]);
});

it('belongs to a form submission', function (): void {
    $payment = Payment::create([
        'form_submission_id' => $this->submission->id,
        'provider' => 'stripe',
        'status' => PaymentStatus::PENDING,
        'provider_session_id' => 'cs_test_123',
        'amount' => 5000,
        'currency' => 'usd',
    ]);

    expect($payment->submission)->toBeInstanceOf(FormSubmission::class);
    expect($payment->submission->id)->toBe($this->submission->id);
});

it('casts status to PaymentStatus enum', function (): void {
    $payment = Payment::create([
        'form_submission_id' => $this->submission->id,
        'provider' => 'stripe',
        'status' => PaymentStatus::SUCCEEDED,
        'provider_session_id' => 'cs_test_456',
        'amount' => 2500,
        'currency' => 'usd',
    ]);

    expect($payment->fresh()->status)->toBe(PaymentStatus::SUCCEEDED);
});

it('scopes to succeeded payments', function (): void {
    Payment::create([
        'form_submission_id' => $this->submission->id,
        'provider' => 'stripe',
        'status' => PaymentStatus::SUCCEEDED,
        'provider_session_id' => 'cs_1',
        'amount' => 1000,
        'currency' => 'usd',
    ]);

    Payment::create([
        'form_submission_id' => $this->submission->id,
        'provider' => 'stripe',
        'status' => PaymentStatus::FAILED,
        'provider_session_id' => 'cs_2',
        'amount' => 1000,
        'currency' => 'usd',
    ]);

    expect(Payment::succeeded()->count())->toBe(1);
    expect(Payment::pending()->count())->toBe(0);
    expect(Payment::failed()->count())->toBe(1);
});

it('is accessible via dynamic relationship on FormSubmission', function (): void {
    $payment = Payment::create([
        'form_submission_id' => $this->submission->id,
        'provider' => 'stripe',
        'status' => PaymentStatus::PENDING,
        'provider_session_id' => 'cs_test_rel',
        'amount' => 3000,
        'currency' => 'usd',
    ]);

    expect($this->submission->payment)->toBeInstanceOf(Payment::class);
    expect($this->submission->payment->id)->toBe($payment->id);
});
