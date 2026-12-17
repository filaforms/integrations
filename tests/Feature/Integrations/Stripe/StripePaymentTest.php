<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Data\Payments\PaymentWebhookEventData;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentEventType;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Events\PaymentWebhookReceived;
use FilaForms\Integrations\Integrations\Payments\Listeners\UpdateSubmissionPaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use FilaForms\Integrations\Integrations\Payments\Stripe\Data\StripeConnectConfigData;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripeCheckoutService;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripeIntegration;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripePaymentFieldType;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripePaymentSettingsData;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

describe('StripeCheckoutService', function (): void {
    it('calculates application fee correctly', function (): void {
        $service = new StripeCheckoutService;

        // 2% of $50.00 (5000 cents) = $1.00 (100 cents)
        expect($service->calculateApplicationFee(5000, 2))->toBe(100);

        // 2% of $1.00 (100 cents) = $0.02 (2 cents)
        expect($service->calculateApplicationFee(100, 2))->toBe(2);

        // 5% of $99.99 (9999 cents) = $5.00 (500 cents, ceil)
        expect($service->calculateApplicationFee(9999, 5))->toBe(500);

        // 2% of $0.50 (50 cents) = $0.01 (1 cent)
        expect($service->calculateApplicationFee(50, 2))->toBe(1);
    });

    it('returns zero fee when percentage is zero', function (): void {
        $service = new StripeCheckoutService;
        expect($service->calculateApplicationFee(5000, 0))->toBe(0);
    });
});

describe('StripeConnectConfigData', function (): void {
    it('creates from array with snake_case keys', function (): void {
        $data = StripeConnectConfigData::from([
            'stripe_account_id' => 'acct_123',
            'stripe_account_name' => 'Test Business',
            'default_currency' => 'EUR',
        ]);

        expect($data->stripeAccountId)->toBe('acct_123');
        expect($data->stripeAccountName)->toBe('Test Business');
        expect($data->defaultCurrency)->toBe('EUR');
        expect($data->isConnected)->toBeFalse();
    });

    it('has sensible defaults', function (): void {
        $data = StripeConnectConfigData::from([
            'stripe_account_id' => 'acct_456',
        ]);

        expect($data->stripeAccountName)->toBe('');
        expect($data->defaultCurrency)->toBe('');
        expect($data->isConnected)->toBeFalse();
    });
});

describe('StripeIntegration', function (): void {
    it('validates config with connected account', function (): void {
        $integration = new StripeIntegration;

        expect($integration->validateConfig([
            'stripe_account_id' => 'acct_123',
            'is_connected' => true,
        ]))->toBeTrue();
    });

    it('rejects config without connected account', function (): void {
        $integration = new StripeIntegration;

        expect($integration->validateConfig([]))->toBeFalse();
        expect($integration->validateConfig([
            'stripe_account_id' => '',
        ]))->toBeFalse();
    });

    it('does not require oauth (uses Stripe Connect onboarding)', function (): void {
        $integration = new StripeIntegration;
        expect($integration->requiresOAuth())->toBeFalse();
        expect($integration->requiresConnection())->toBeTrue();
    });

    it('returns correct provider key and metadata', function (): void {
        $integration = new StripeIntegration;

        expect($integration->getKey())->toBe('stripe');
        expect($integration->getName())->toBe('Stripe');
    });
});

describe('StripeEmbeddedCheckout', function (): void {
    it('builds embedded session params with return_url', function (): void {
        $service = new StripeCheckoutService;

        $params = $service->buildEmbeddedSessionParams(
            amount: 5000,
            currency: 'usd',
            description: 'Test payment',
            returnUrl: 'https://example.com/return?session_id={CHECKOUT_SESSION_ID}',
            formId: '01ABCDEF',
            submissionId: '01GHIJKL',
            applicationFeePercent: 2,
        );

        expect($params['ui_mode'])->toBe('embedded')
            ->and($params['mode'])->toBe('payment')
            ->and($params['return_url'])->toContain('{CHECKOUT_SESSION_ID}')
            ->and($params['line_items'][0]['price_data']['unit_amount'])->toBe(5000)
            ->and($params['line_items'][0]['price_data']['currency'])->toBe('usd')
            ->and($params['payment_intent_data']['application_fee_amount'])->toBe(100)
            ->and($params)->not->toHaveKey('success_url')
            ->and($params)->not->toHaveKey('cancel_url');
    });

    it('builds params with zero fee when percent is zero', function (): void {
        $service = new StripeCheckoutService;

        $params = $service->buildEmbeddedSessionParams(
            amount: 5000,
            currency: 'usd',
            description: 'Test',
            returnUrl: 'https://example.com/return',
            formId: '01ABCDEF',
            submissionId: '01GHIJKL',
            applicationFeePercent: 0,
        );

        expect($params['payment_intent_data']['application_fee_amount'])->toBe(0);
    });
});

describe('StripePaymentFieldType', function (): void {
    it('has correct key', function (): void {
        $fieldType = new StripePaymentFieldType;
        expect($fieldType->data->key)->toBe('stripe_payment');
    });

    it('has correct label', function (): void {
        $fieldType = new StripePaymentFieldType;
        expect($fieldType->data->label)->toBe('Stripe Payment');
    });

    it('uses string data type', function (): void {
        $fieldType = new StripePaymentFieldType;
        expect($fieldType->data->dataType->value)->toBe('string');
    });

    it('has settings data class configured', function (): void {
        $fieldType = new StripePaymentFieldType;
        expect($fieldType->data->settingsDataClass)->toBe(StripePaymentSettingsData::class);
    });

    it('is not searchable or sortable', function (): void {
        $fieldType = new StripePaymentFieldType;
        expect($fieldType->data->searchable)->toBeFalse()
            ->and($fieldType->data->sortable)->toBeFalse();
    });

    it('declares post-submission component metadata', function (): void {
        $fieldType = new StripePaymentFieldType;

        expect($fieldType->data->postSubmissionComponent)->toBe('filaforms-integrations.stripe-embedded-checkout');
        expect($fieldType->data->scripts)->toBe(['https://js.stripe.com/v3/']);
        expect($fieldType->data->onFieldTypeSelected)->toBeNull();
    });

    it('defines a table column that resolves payment status from related model', function (): void {
        $fieldType = new StripePaymentFieldType;
        $tableColumn = $fieldType->data->tableColumn;

        expect($tableColumn)->toBeInstanceOf(Closure::class);
    });

    it('defines an infolist entry that resolves payment details', function (): void {
        $fieldType = new StripePaymentFieldType;
        $infolistEntry = $fieldType->data->infolistEntry;

        expect($infolistEntry)->toBeInstanceOf(Closure::class);
    });
});

describe('StripePaymentSettingsData', function (): void {
    it('creates from array with defaults', function (): void {
        $data = StripePaymentSettingsData::from([]);

        expect($data->amount)->toBe(0)
            ->and($data->currency)->toBe('')
            ->and($data->description)->toBe('');
    });

    it('creates from array with values', function (): void {
        $data = StripePaymentSettingsData::from([
            'amount' => 5000,
            'currency' => 'EUR',
            'description' => 'Registration fee',
        ]);

        expect($data->amount)->toBe(5000)
            ->and($data->currency)->toBe('EUR')
            ->and($data->description)->toBe('Registration fee');
    });

    it('formats amount for display', function (): void {
        $data = StripePaymentSettingsData::from(['amount' => 5000, 'currency' => 'USD']);
        expect($data->formattedAmount())->toBe('50.00');
    });

    it('formats zero-decimal currencies correctly', function (): void {
        $data = StripePaymentSettingsData::from(['amount' => 5000, 'currency' => 'JPY']);
        expect($data->formattedAmount())->toBe('5000');
    });
});

describe('UpdateSubmissionPaymentStatus', function (): void {
    it('updates submission to succeeded on payment success webhook', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create([
            'form_id' => $form->id,
        ]);

        $payment = Payment::create([
            'form_submission_id' => $submission->id,
            'provider' => 'stripe',
            'status' => PaymentStatus::PENDING,
            'provider_session_id' => 'cs_test_123',
            'amount' => 5000,
            'currency' => 'usd',
        ]);

        $eventData = new PaymentWebhookEventData(
            eventType: PaymentEventType::SUCCEEDED,
            eventId: 'evt_123',
            sessionId: 'cs_test_123',
            status: PaymentStatus::SUCCEEDED,
            amount: 5000,
            currency: 'usd',
        );

        $listener = new UpdateSubmissionPaymentStatus;
        $listener->handle(new PaymentWebhookReceived(provider: 'stripe', event: $eventData));

        expect($payment->fresh()->status)->toBe(PaymentStatus::SUCCEEDED);
    });

    it('updates submission to failed on payment failure webhook', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create([
            'form_id' => $form->id,
        ]);

        $payment = Payment::create([
            'form_submission_id' => $submission->id,
            'provider' => 'stripe',
            'status' => PaymentStatus::PENDING,
            'provider_session_id' => 'cs_test_456',
            'amount' => 5000,
            'currency' => 'usd',
        ]);

        $eventData = new PaymentWebhookEventData(
            eventType: PaymentEventType::FAILED,
            eventId: 'evt_456',
            sessionId: 'cs_test_456',
            status: PaymentStatus::FAILED,
            amount: 5000,
            currency: 'usd',
        );

        $listener = new UpdateSubmissionPaymentStatus;
        $listener->handle(new PaymentWebhookReceived(provider: 'stripe', event: $eventData));

        expect($payment->fresh()->status)->toBe(PaymentStatus::FAILED);
    });

    it('ignores webhook when no matching submission exists', function (): void {
        $eventData = new PaymentWebhookEventData(
            eventType: PaymentEventType::SUCCEEDED,
            eventId: 'evt_789',
            sessionId: 'cs_nonexistent',
            status: PaymentStatus::SUCCEEDED,
            amount: 5000,
            currency: 'usd',
        );

        $listener = new UpdateSubmissionPaymentStatus;
        $listener->handle(new PaymentWebhookReceived(provider: 'stripe', event: $eventData));

        expect(true)->toBeTrue();
    });
});

describe('StripePaymentFieldType display integration', function (): void {
    function makeFormFieldData(): FormFieldData
    {
        return FormFieldData::from([
            'id' => Str::ulid()->toString(),
            'code' => 'stripe_payment',
            'type' => 'stripe_payment',
            'label' => 'Payment',
            'description' => null,
            'placeholder' => null,
            'validationRules' => new DataCollection(ValidationRuleData::class, []),
            'settings' => new FormFieldSettingsData,
            'width' => '100',
            'sortOrder' => 0,
            'active' => true,
            'options' => [],
        ]);
    }

    function buildTableColumn(): TextColumn
    {
        $fieldType = new StripePaymentFieldType;
        $closure = $fieldType->data->tableColumn;

        return $closure(makeFormFieldData());
    }

    function buildInfolistEntry(): TextEntry
    {
        $fieldType = new StripePaymentFieldType;
        $closure = $fieldType->data->infolistEntry;

        return $closure(makeFormFieldData());
    }

    it('table column shows payment status from related payment', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

        Payment::create([
            'form_submission_id' => $submission->id,
            'provider' => 'stripe',
            'status' => PaymentStatus::SUCCEEDED,
            'provider_session_id' => 'cs_test_display_1',
            'amount' => 5000,
            'currency' => 'usd',
        ]);

        $column = buildTableColumn();
        $stateCallback = $column->getGetStateUsingCallback();

        expect($stateCallback)->toBeInstanceOf(Closure::class);

        $result = $stateCallback($submission->fresh());

        expect($result)->toBe('Succeeded · USD 50.00');
    });

    it('table column returns null when no payment exists', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

        $column = buildTableColumn();
        $stateCallback = $column->getGetStateUsingCallback();

        $result = $stateCallback($submission->fresh());

        expect($result)->toBeNull();
    });

    it('infolist entry shows formatted payment details', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

        Payment::create([
            'form_submission_id' => $submission->id,
            'provider' => 'stripe',
            'status' => PaymentStatus::SUCCEEDED,
            'provider_session_id' => 'cs_test_display_2',
            'amount' => 5000,
            'currency' => 'usd',
        ]);

        $entry = buildInfolistEntry();
        $ref = new ReflectionProperty($entry, 'getConstantStateUsing');
        $stateCallback = $ref->getValue($entry);

        expect($stateCallback)->toBeInstanceOf(Closure::class);

        $result = $stateCallback($submission->fresh());

        expect($result)->toBe('Succeeded — USD 50.00');
    });

    it('infolist entry shows "No payment" when no payment exists', function (): void {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

        $entry = buildInfolistEntry();
        $ref = new ReflectionProperty($entry, 'getConstantStateUsing');
        $stateCallback = $ref->getValue($entry);

        $result = $stateCallback($submission->fresh());

        expect($result)->toBe('No payment');
    });
});
