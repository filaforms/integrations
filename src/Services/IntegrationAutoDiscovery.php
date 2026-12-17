<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

use FilaForms\Integrations\Contracts\IntegrationInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RecursiveRegexIterator;
use ReflectionClass;
use RegexIterator;

/**
 * Service for auto-discovering integration classes
 *
 * Scans the Integrations directory and finds all classes that
 * end with "Integration.php" and implement IntegrationInterface.
 */
class IntegrationAutoDiscovery
{
    /**
     * Discover all integration classes in the package
     *
     * @param  string  $integrationsPath  Absolute path to Integrations directory
     * @param  string  $namespace  Base namespace for integrations
     * @return array<class-string<IntegrationInterface>>
     */
    public function discover(string $integrationsPath, string $namespace): array
    {
        if (! is_dir($integrationsPath)) {
            return [];
        }

        $integrations = [];

        // Recursively find all *Integration.php files
        $directory = new RecursiveDirectoryIterator($integrationsPath);
        $iterator = new RecursiveIteratorIterator($directory);
        $regex = new RegexIterator($iterator, '/^.+Integration\.php$/i', RecursiveRegexIterator::GET_MATCH);

        foreach ($regex as $file) {
            $filePath = $file[0];

            // Convert file path to class name
            $className = $this->filePathToClassName($filePath, $integrationsPath, $namespace);

            // Verify class exists and implements IntegrationInterface
            if ($this->isValidIntegrationClass($className)) {
                $integrations[] = $className;
            }
        }

        return $integrations;
    }

    /**
     * Convert file path to fully qualified class name
     */
    private function filePathToClassName(string $filePath, string $basePath, string $namespace): string
    {
        // Get relative path from base path
        $relativePath = str_replace($basePath, '', $filePath);

        // Remove leading slash and .php extension
        $relativePath = ltrim($relativePath, DIRECTORY_SEPARATOR);
        $relativePath = str_replace('.php', '', $relativePath);

        // Convert path separators to namespace separators
        $classPath = str_replace(DIRECTORY_SEPARATOR, '\\', $relativePath);

        return $namespace.'\\'.$classPath;
    }

    /**
     * Check if a class name is a valid integration class
     */
    private function isValidIntegrationClass(string $className): bool
    {
        if (! class_exists($className)) {
            return false;
        }

        $reflection = new ReflectionClass($className);

        // Skip abstract classes
        if ($reflection->isAbstract()) {
            return false;
        }

        // Must implement IntegrationInterface
        return $reflection->implementsInterface(IntegrationInterface::class);
    }

    /**
     * Get integration classes grouped by category
     *
     * @param  array<class-string<IntegrationInterface>>  $integrations
     * @return array<string, array<class-string<IntegrationInterface>>>
     */
    public function groupByCategory(array $integrations): array
    {
        $grouped = [];

        foreach ($integrations as $class) {
            /** @var IntegrationInterface $instance */
            $instance = app($class);
            $category = $instance->getCategory()->value;

            if (! isset($grouped[$category])) {
                $grouped[$category] = [];
            }

            $grouped[$category][] = $class;
        }

        return $grouped;
    }
}
