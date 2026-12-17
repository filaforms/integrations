<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Events;

use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookDispatching
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public FormIntegration $integration,
        public array $payload,
        public array $headers,
        public array $meta,
        public array $tags,
    ) {}
}
