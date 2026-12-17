<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines;

use FilaForms\Integrations\Pipelines\Guards\CapabilityGuard;
use FilaForms\Integrations\Pipelines\Guards\ConnectionHealthGuard;
use FilaForms\Integrations\Pipelines\Guards\EventTypeGuard;
use FilaForms\Integrations\Pipelines\Guards\HandlerGuard;
use Illuminate\Support\Facades\Pipeline;

class IntegrationGuardPipeline
{
    public static function process(IntegrationContext $context): IntegrationContext
    {
        return Pipeline::send($context)
            ->through([
                HandlerGuard::class,
                EventTypeGuard::class,
                ConnectionHealthGuard::class,
                CapabilityGuard::class,
            ])
            ->thenReturn();
    }
}
