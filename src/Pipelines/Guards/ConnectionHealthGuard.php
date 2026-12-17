<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines\Guards;

use Closure;
use FilaForms\Integrations\Enums\ConnectionStatus;
use FilaForms\Integrations\Pipelines\IntegrationContext;

class ConnectionHealthGuard
{
    public function handle(IntegrationContext $context, Closure $next): mixed
    {
        if (! $context->handler->requiresConnection()) {
            return $next($context);
        }

        $connection = $context->integration->connection;

        if (! $connection) {
            return $context->skip('No connection configured');
        }

        if ($connection->status !== ConnectionStatus::Connected) {
            return $context->skip("Connection status: {$connection->status->value}");
        }

        return $next($context);
    }
}
