<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

use Carbon\Carbon;
use FilaForms\Integrations\Contracts\FieldMappingInterface;
use FilaForms\Integrations\Data\FieldMappingData;
use Illuminate\Support\Arr;

/**
 * Service for mapping form fields to integration fields
 *
 * This is the critical "Question Mapper" component that enables scaling
 * to 150+ integrations without custom code per integration.
 */
class FieldMapper implements FieldMappingInterface
{
    /**
     * Map submission data using field mapping configuration
     *
     * @param  array<string, mixed>  $submissionData
     * @return array<string, mixed>
     */
    public function map(array $submissionData, FieldMappingData $mapping): array
    {
        $mapped = [];

        // Process field mappings
        foreach ($mapping->fieldMappings as $formFieldCode => $integrationFieldName) {
            // Get value from submission data (supports dot notation for nested fields)
            $value = Arr::get($submissionData, $formFieldCode);

            // Skip if value is null and we don't want to include nulls
            if ($value === null) {
                continue;
            }

            // Apply transformation if defined
            if (isset($mapping->transformations[$formFieldCode])) {
                $value = $this->transform($value, $mapping->transformations[$formFieldCode]);
            }

            // Set the mapped value (supports dot notation for nested output)
            Arr::set($mapped, $integrationFieldName, $value);
        }

        // Add static values
        foreach ($mapping->staticValues as $field => $value) {
            Arr::set($mapped, $field, $value);
        }

        // Include unmapped fields if configured
        if ($mapping->includeUnmappedFields) {
            collect($submissionData)
                ->except(array_keys($mapping->fieldMappings))
                ->reject(fn ($value, $key) => Arr::has($mapped, $key))
                ->each(fn ($value, $key) => Arr::set($mapped, $key, $value));
        }

        return $mapped;
    }

    /**
     * Transform a single value based on transformation type
     */
    public function transform(mixed $value, string $transformation): mixed
    {
        // Handle null values
        if ($value === null) {
            return null;
        }

        return match ($transformation) {
            'uppercase' => is_string($value) ? str($value)->upper()->toString() : $value,
            'lowercase' => is_string($value) ? str($value)->lower()->toString() : $value,
            'trim' => is_string($value) ? str($value)->trim()->toString() : $value,
            'date_iso' => $this->transformToIsoDate($value),
            'date_us' => $this->transformToUsDate($value),
            'boolean' => (bool) $value,
            'number' => is_numeric($value) ? (float) $value : $value,
            'integer' => is_numeric($value) ? (int) $value : $value,
            'string' => (string) $value,
            'json' => is_string($value) ? $value : json_encode($value),
            'comma_separated' => is_array($value) ? implode(', ', $value) : $value,
            'first_item' => is_array($value) ? ($value[0] ?? null) : $value,
            'last_item' => is_array($value) ? ($value[array_key_last($value)] ?? null) : $value,
            'count' => is_array($value) || is_countable($value) ? count($value) : (is_string($value) ? strlen($value) : 1),
            'none' => $value,
            default => $value,
        };
    }

    /**
     * Get available transformation types
     *
     * @return array<string, string>
     */
    public function getAvailableTransformations(): array
    {
        return [
            'none' => 'No transformation',
            'uppercase' => 'UPPERCASE',
            'lowercase' => 'lowercase',
            'trim' => 'Trim whitespace',
            'date_iso' => 'ISO 8601 date (YYYY-MM-DD)',
            'date_us' => 'US date (MM/DD/YYYY)',
            'boolean' => 'Convert to true/false',
            'number' => 'Convert to number',
            'integer' => 'Convert to integer',
            'string' => 'Convert to string',
            'json' => 'Convert to JSON',
            'comma_separated' => 'Array to comma-separated string',
            'first_item' => 'First item from array',
            'last_item' => 'Last item from array',
            'count' => 'Count items (array) or length (string)',
        ];
    }

    private function transformToIsoDate(mixed $value): ?string
    {
        return rescue(fn (): string => Carbon::parse($value)->toIso8601String(), report: false);
    }

    private function transformToUsDate(mixed $value): ?string
    {
        return rescue(fn (): string => Carbon::parse($value)->format('m/d/Y'), report: false);
    }
}
