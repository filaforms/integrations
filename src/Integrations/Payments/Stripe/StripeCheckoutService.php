<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Data\Payments\CheckoutResult;
use FilaForms\Integrations\Data\Payments\PaymentRequestData;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class StripeCheckoutService
{
    protected ?StripeClient $stripe = null;

    protected function getStripeClient(): StripeClient
    {
        return $this->stripe ??= new StripeClient(
            config('filaforms-integrations.stripe.secret_key') ?? ''
        );
    }

    /**
     * Create a Stripe Checkout session as a direct charge on the connected account
     *
     * @throws ApiErrorException
     */
    public function createSession(
        Form $form,
        FormSubmission $submission,
        PaymentRequestData $request,
        string $connectedAccountId
    ): CheckoutResult {
        $feePercent = (int) config('filaforms-integrations.stripe.fee_percent', 2);
        $applicationFee = $this->calculateApplicationFee($request->amount, $feePercent);

        $params = [
            'mode' => 'payment',
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => $request->currency,
                        'product_data' => [
                            'name' => $request->description,
                        ],
                        'unit_amount' => $request->amount,
                    ],
                    'quantity' => 1,
                ],
            ],
            'payment_intent_data' => [
                'application_fee_amount' => $applicationFee,
            ],
            'success_url' => $request->successUrl,
            'cancel_url' => $request->cancelUrl,
            'metadata' => array_merge(
                [
                    'form_id' => $form->id,
                    'submission_id' => $submission->id,
                ],
                $request->metadata
            ),
        ];

        if ($request->customerEmail) {
            $params['customer_email'] = $request->customerEmail;
        }

        $session = $this->getStripeClient()->checkout->sessions->create($params, [
            'stripe_account' => $connectedAccountId,
        ]);

        return new CheckoutResult(
            sessionId: $session->id,
            checkoutUrl: $session->url,
            status: $this->mapStripeStatus($session->status),
            amount: $request->amount,
            currency: $request->currency,
            paymentIntentId: $session->payment_intent,
            customerId: $session->customer,
            providerData: [
                'mode' => $session->mode,
                'expires_at' => $session->expires_at,
                'application_fee' => $applicationFee,
                'connected_account' => $connectedAccountId,
            ]
        );
    }

    /**
     * Retrieve an existing checkout session from a connected account
     *
     * @throws ApiErrorException
     */
    public function retrieveSession(string $sessionId, string $connectedAccountId): CheckoutResult
    {
        $session = $this->getStripeClient()->checkout->sessions->retrieve($sessionId, [], [
            'stripe_account' => $connectedAccountId,
        ]);

        return new CheckoutResult(
            sessionId: $session->id,
            checkoutUrl: $session->url ?? '',
            status: $this->mapStripeStatus($session->status),
            amount: $session->amount_total ?? 0,
            currency: $session->currency ?? config('filaforms-integrations.stripe.currency', 'USD'),
            paymentIntentId: $session->payment_intent,
            customerId: $session->customer,
            providerData: [
                'payment_status' => $session->payment_status,
                'mode' => $session->mode,
                'connected_account' => $connectedAccountId,
            ]
        );
    }

    /**
     * Calculate application fee in smallest currency unit
     */
    public function calculateApplicationFee(int $amount, int $feePercent): int
    {
        if ($feePercent <= 0) {
            return 0;
        }

        return (int) ceil($amount * ($feePercent / 100));
    }

    /**
     * Build parameters for an embedded checkout session (testable without Stripe API call)
     *
     * @return array<string, mixed>
     */
    public function buildEmbeddedSessionParams(
        int $amount,
        string $currency,
        string $description,
        string $returnUrl,
        string $formId,
        string $submissionId,
        int $applicationFeePercent = 0,
    ): array {
        $applicationFee = $this->calculateApplicationFee($amount, $applicationFeePercent);

        return [
            'ui_mode' => 'embedded',
            'mode' => 'payment',
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => ['name' => $description],
                        'unit_amount' => $amount,
                    ],
                    'quantity' => 1,
                ],
            ],
            'payment_intent_data' => [
                'application_fee_amount' => $applicationFee,
            ],
            'redirect_on_completion' => 'if_required',
            'return_url' => $returnUrl,
            'metadata' => [
                'form_id' => $formId,
                'submission_id' => $submissionId,
            ],
        ];
    }

    /**
     * Create an embedded checkout session on the connected account
     *
     * @return array{client_secret: string, session_id: string}
     *
     * @throws ApiErrorException
     */
    public function createEmbeddedSession(
        int $amount,
        string $currency,
        string $description,
        string $returnUrl,
        string $formId,
        string $submissionId,
        string $connectedAccountId,
        ?string $customerEmail = null,
    ): array {
        $feePercent = (int) config('filaforms-integrations.stripe.fee_percent', 2);

        $params = $this->buildEmbeddedSessionParams(
            amount: $amount,
            currency: $currency,
            description: $description,
            returnUrl: $returnUrl,
            formId: $formId,
            submissionId: $submissionId,
            applicationFeePercent: $feePercent,
        );

        if ($customerEmail) {
            $params['customer_email'] = $customerEmail;
        }

        $session = $this->getStripeClient()->checkout->sessions->create($params, [
            'stripe_account' => $connectedAccountId,
        ]);

        return [
            'client_secret' => $session->client_secret,
            'session_id' => $session->id,
        ];
    }

    protected function mapStripeStatus(?string $status): string
    {
        return match ($status) {
            'complete' => 'complete',
            'expired' => 'expired',
            'open' => 'pending',
            default => 'pending',
        };
    }
}
