<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Contracts;

use FilaForms\Integrations\Data\FieldMappingData;

/**
 * Interface for field mapping implementations
 *
 * Defines how form field data should be transformed and mapped
 * to integration-specific field structures.
 */
interface FieldMappingInterface
{
    /**
     * Map submission data using field mapping configuration
     *
     * @param  array<string, mixed>  $submissionData  Raw form submission data
     * @param  FieldMappingData  $mapping  Field mapping configuration
     * @return array<string, mixed> Mapped data ready for integration
     */
    public function map(array $submissionData, FieldMappingData $mapping): array;

    /**
     * Transform a single value based on transformation type
     *
     * Supported transformations:
     * - uppercase: Convert to UPPERCASE
     * - lowercase: Convert to lowercase
     * - date_iso: Convert to ISO 8601 date string
     * - boolean: Cast to boolean
     * - number: Cast to number
     * - trim: Remove leading/trailing whitespace
     */
    public function transform(mixed $value, string $transformation): mixed;

    /**
     * Get available transformation types
     *
     * @return array<string, string> transformation_key => transformation_label
     */
    public function getAvailableTransformations(): array;
}
