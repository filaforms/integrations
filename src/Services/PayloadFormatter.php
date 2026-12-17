<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

/**
 * Service for formatting payloads for different integration types
 *
 * Provides different payload formats optimized for specific integration categories.
 */
class PayloadFormatter
{
    /**
     * Format payload for standard webhook integrations
     *
     * Returns structured payload with metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function formatStandard(array $data): array
    {
        return [
            'data' => $data,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Format payload for automation platforms (flat structure)
     *
     * Automation platforms prefer flat key-value pairs.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function formatFlat(array $data): array
    {
        return $this->flatten($data);
    }

    /**
     * Format payload for minimal size (CRM/storage integrations)
     *
     * Removes null values and empty arrays to reduce payload size.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function formatMinimal(array $data): array
    {
        return $this->removeEmptyValues($data);
    }

    /**
     * Flatten nested array to dot notation
     *
     * @param  array<string, mixed>  $array
     * @return array<string, mixed>
     */
    private function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $newKey = $prefix === '' ? $key : $prefix.'_'.$key;

            if (is_array($value) && $value !== []) {
                $result = array_merge($result, $this->flatten($value, $newKey));
            } else {
                $result[$newKey] = $value;
            }
        }

        return $result;
    }

    /**
     * Remove null values and empty arrays recursively
     *
     * @param  array<string, mixed>  $array
     * @return array<string, mixed>
     */
    private function removeEmptyValues(array $array): array
    {
        return array_filter($array, function ($value): bool {
            if (is_array($value)) {
                return $this->removeEmptyValues($value) !== [];
            }

            return $value !== null && $value !== '';
        });
    }
}
