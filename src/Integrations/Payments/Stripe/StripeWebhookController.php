<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use FilaForms\Integrations\Integrations\Payments\Shared\AbstractPaymentWebhookController;
use Illuminate\Http\Request;

class StripeWebhookController extends AbstractPaymentWebhookController
{
    protected function getProviderKey(): string
    {
        return StripeIntegration::KEY;
    }

    protected function getSignature(Request $request): string
    {
        return $request->header('Stripe-Signature', '');
    }
}
