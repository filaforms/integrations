<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments;

class WebhookRouteDefinition
{
    public function __construct(
        public string $path,
        public string $controller,
        public string $method = 'handle',
    ) {}
}
