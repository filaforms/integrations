<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Enums;

/**
 * Webhook payload format options
 */
enum WebhookPayloadFormat: string
{
    case DEFAULT = 'default';
    case FLAT = 'flat';
    case FORM_DATA = 'form_data';

    public function label(): string
    {
        return match ($this) {
            self::DEFAULT => 'Default (Nested JSON)',
            self::FLAT => 'Flat JSON (recommended for Zapier)',
            self::FORM_DATA => 'Form Data (URL-encoded)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
