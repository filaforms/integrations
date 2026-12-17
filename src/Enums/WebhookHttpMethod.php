<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Enums;

/**
 * HTTP methods for webhook requests
 */
enum WebhookHttpMethod: string
{
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->value])
            ->all();
    }
}
