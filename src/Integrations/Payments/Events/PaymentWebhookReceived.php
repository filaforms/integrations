<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Events;

use FilaForms\Integrations\Data\Payments\PaymentWebhookEventData;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event dispatched when a payment webhook is received from a provider
 */
class PaymentWebhookReceived
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $provider,
        public PaymentWebhookEventData $event
    ) {}
}
