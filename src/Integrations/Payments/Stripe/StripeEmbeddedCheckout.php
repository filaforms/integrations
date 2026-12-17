<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Stripe\Exception\ApiErrorException;

class StripeEmbeddedCheckout extends Component
{
    public string $submissionId;

    public string $clientSecret = '';

    public string $publishableKey = '';

    public string $connectedAccountId = '';

    public string $sessionId = '';

    public string $errorMessage = '';

    public bool $isLoading = true;

    public function mount(string $submissionId): void
    {
        $this->submissionId = $submissionId;
        $this->publishableKey = config('filaforms-integrations.stripe.publishable_key', '');

        $this->initializeCheckout();
    }

    protected function initializeCheckout(): void
    {
        $submissionModel = FilaForms::submissionModel();
        $submission = $submissionModel::find($this->submissionId);

        if (! $submission instanceof FormSubmission) {
            $this->errorMessage = 'Submission not found.';
            $this->isLoading = false;

            return;
        }

        $form = $submission->form;

        $integration = FormIntegration::query()
            ->where('form_id', $form->id)
            ->ofType(StripeIntegration::KEY)
            ->active()
            ->first();

        if (! $integration instanceof FormIntegration) {
            $this->errorMessage = 'Stripe is not connected for this form.';
            $this->isLoading = false;

            return;
        }

        $stripeConfig = StripeIntegration::resolveConfig($integration);

        if (! $stripeConfig->isConnected) {
            $this->errorMessage = 'Stripe account is not connected.';
            $this->isLoading = false;

            return;
        }

        $this->connectedAccountId = $stripeConfig->stripeAccountId;

        $paymentField = $this->findPaymentFieldSettings($form);

        if (! $paymentField instanceof StripePaymentSettingsData) {
            $this->errorMessage = 'Payment configuration not found.';
            $this->isLoading = false;

            return;
        }

        if ($stripeConfig->defaultCurrency === '') {
            $this->errorMessage = 'Currency not configured. Set a default currency in your Stripe integration settings.';
            $this->isLoading = false;

            return;
        }

        $currency = strtolower($stripeConfig->defaultCurrency);

        try {
            $checkoutService = app(StripeCheckoutService::class);

            $returnUrl = route('filaforms.payment.return', ['provider' => StripeIntegration::KEY, 'submission' => $this->submissionId])
                .'?session_id={CHECKOUT_SESSION_ID}';

            $result = $checkoutService->createEmbeddedSession(
                amount: $paymentField->amount,
                currency: $currency,
                description: $paymentField->description ?: $form->name,
                returnUrl: $returnUrl,
                formId: $form->id,
                submissionId: $submission->id,
                connectedAccountId: $stripeConfig->stripeAccountId,
            );

            $this->clientSecret = $result['client_secret'];
            $this->sessionId = $result['session_id'];

            Payment::create([
                'form_submission_id' => $submission->id,
                'provider' => StripeIntegration::KEY,
                'status' => PaymentStatus::PENDING,
                'provider_session_id' => $result['session_id'],
                'amount' => $paymentField->amount,
                'currency' => $currency,
            ]);
        } catch (ApiErrorException $apiErrorException) {
            $this->errorMessage = 'Unable to initialize payment. Please try again.';
            report($apiErrorException);
        }

        $this->isLoading = false;
    }

    protected function findPaymentFieldSettings(Form $form): ?StripePaymentSettingsData
    {
        $formSchema = $form->getFormSchema();

        foreach ($formSchema->getAllFields() as $field) {
            if ($field->type === 'stripe_payment') {
                return StripePaymentSettingsData::from($field->settings->additional ?? []);
            }
        }

        return null;
    }

    /**
     * Verify payment completion after Stripe's onComplete callback (card payments).
     *
     * @return array{success: bool, message: string}
     */
    public function confirmPayment(): array
    {
        if ($this->sessionId === '') {
            return ['success' => false, 'message' => 'No session to confirm.'];
        }

        $payment = Payment::query()
            ->where('provider_session_id', $this->sessionId)
            ->where('form_submission_id', $this->submissionId)
            ->first();

        if (! $payment instanceof Payment) {
            return ['success' => false, 'message' => 'Payment record not found.'];
        }

        try {
            $checkoutService = app(StripeCheckoutService::class);
            $result = $checkoutService->retrieveSession($this->sessionId, $this->connectedAccountId);

            if ($result->status !== 'complete') {
                return ['success' => false, 'message' => 'Payment has not been completed.'];
            }

            $payment->update(['status' => PaymentStatus::SUCCEEDED]);

            $this->dispatch('payment-completed', submissionId: $this->submissionId);

            return ['success' => true, 'message' => 'Payment confirmed.'];
        } catch (ApiErrorException $apiErrorException) {
            report($apiErrorException);

            return ['success' => false, 'message' => 'Unable to verify payment. Please refresh the page.'];
        }
    }

    public function render(): View
    {
        return view('filaforms-integrations::livewire.stripe-embedded-checkout');
    }
}
