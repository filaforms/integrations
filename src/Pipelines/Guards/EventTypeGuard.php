<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines\Guards;

use Closure;
use FilaForms\Integrations\Pipelines\IntegrationContext;

class EventTypeGuard
{
    public function handle(IntegrationContext $context, Closure $next): mixed
    {
        $supportedEvents = $context->handler->getSupportedEvents();

        if (! in_array($context->eventData->type, $supportedEvents, true)) {
            return $context->skip("Handler does not support event: {$context->eventData->type->value}");
        }

        return $next($context);
    }
}
