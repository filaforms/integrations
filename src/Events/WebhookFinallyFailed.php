<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Events;

use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationDelivery;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookFinallyFailed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public FormIntegration $integration,
        public IntegrationDelivery $delivery,
        public IntegrationResultData $result,
        public int $attempt,
    ) {}
}
