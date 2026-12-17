<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines\Guards;

use Closure;
use FilaForms\Integrations\Pipelines\IntegrationContext;

class HandlerGuard
{
    public function handle(IntegrationContext $context, Closure $next): mixed
    {
        if (! $context->handler) {
            return $context->skip('Handler not found in registry');
        }

        return $next($context);
    }
}
