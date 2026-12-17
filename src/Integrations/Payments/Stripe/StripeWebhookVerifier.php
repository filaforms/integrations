<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Stripe;

use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookVerifier
{
    /** @param array<string, mixed> $headers */
    public function verify(string $payload, string $signature, array $headers): bool
    {
        try {
            $webhookSecret = config('filaforms-integrations.stripe.webhook_secret');

            if (! $webhookSecret) {
                Log::error('Stripe Connect webhook secret not configured');

                return false;
            }

            Webhook::constructEvent($payload, $signature, $webhookSecret);

            return true;
        } catch (SignatureVerificationException) {
            return false;
        }
    }
}
