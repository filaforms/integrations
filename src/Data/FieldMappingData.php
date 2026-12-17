<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Field mapping configuration for integrations
 *
 * Stores how form fields should be mapped to integration-specific fields,
 * including static values and transformations.
 */
#[MapName(SnakeCaseMapper::class)]
class FieldMappingData extends Data
{
    public function __construct(
        /**
         * Maps form field codes to integration field names
         *
         * @var array<string, string> form_field_code => integration_field_name
         *
         * @example ['email' => 'email', 'full_name' => 'name']
         */
        public array $fieldMappings,

        /**
         * Static values to include in the payload
         *
         * These are constant values that don't come from form fields.
         *
         * @var array<string, mixed> field_name => static_value
         *
         * @example ['source' => 'web_form', 'status' => 'active']
         */
        public array $staticValues = [],

        /**
         * Field transformations to apply
         *
         * Transformations are applied before sending to the integration.
         *
         * @var array<string, string> form_field_code => transformation_type
         *
         * @example ['email' => 'lowercase', 'created_at' => 'date_iso']
         */
        public array $transformations = [],

        /**
         * Whether to include form fields that aren't explicitly mapped
         *
         * When true, unmapped fields are passed through with their original names.
         */
        public bool $includeUnmappedFields = false,
    ) {}
}
