<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines\Guards;

use Closure;
use FilaForms\Integrations\Pipelines\IntegrationContext;

class CapabilityGuard
{
    public function handle(IntegrationContext $context, Closure $next): mixed
    {
        $form = $context->integration->form;

        if (! $context->handler->canProcessForm($form)) {
            return $context->skip('Form does not have required fields for this integration');
        }

        return $next($context);
    }
}
