<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Shared;

use Exception;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Contracts\ApiWriteIntegrationInterface;
use FilaForms\Integrations\Data\ApiWriteResult;
use FilaForms\Integrations\Data\FieldMappingData;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\FieldMapper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Generic base class for API-based integrations
 *
 * Provides common functionality for integrations that write data to external APIs.
 * Covers 40+ integrations with minimal provider-specific code required.
 */
abstract class GenericApiIntegration implements ApiWriteIntegrationInterface
{
    public function __construct(
        protected FieldMapper $fieldMapper
    ) {}

    /**
     * Get the API endpoint URL for writing data
     */
    abstract protected function getApiEndpoint(FormIntegration $integration): string;

    /**
     * Get authentication headers for API requests
     *
     * @return array<string, string>
     */
    public function getAuthHeaders(IntegrationConnection $connection): array
    {
        return [];
    }

    /**
     * Build the API payload from mapped data
     *
     * @param  array<string, mixed>  $mappedData
     * @return array<string, mixed>
     */
    protected function buildPayload(array $mappedData): array
    {
        return $mappedData;
    }

    /**
     * Handle the integration event
     */
    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData
    {
        try {
            // Map form fields to integration fields
            $mappedData = $this->mapFormFields(
                FieldMappingData::from($integration->config['field_mapping'] ?? []),
                $event->data
            );

            // Write data to external API
            $result = $this->writeData($integration, $mappedData);

            if ($result->success) {
                return IntegrationResultData::success(
                    statusCode: $result->statusCode ?? 200,
                    response: $result->response,
                    duration: $result->duration,
                );
            }

            return IntegrationResultData::failure(
                error: $result->error ?? 'API write failed',
                errorCode: $result->errorCode ?? 'API_ERROR',
                statusCode: $result->statusCode,
                response: $result->response,
                duration: $result->duration,
            );
        } catch (Exception $exception) {
            return IntegrationResultData::failure(
                error: $exception->getMessage(),
                errorCode: 'EXCEPTION',
            );
        }
    }

    /**
     * Write mapped data to the external API
     */
    public function writeData(FormIntegration $integration, array $mappedData): ApiWriteResult
    {
        $startTime = microtime(true);

        try {
            $connection = $integration->connection;

            if (! $connection) {
                return ApiWriteResult::failure(
                    error: 'No connection linked to this integration',
                    errorCode: 'NO_CONNECTION',
                );
            }

            $response = Http::withHeaders($this->getAuthHeaders($connection))
                ->timeout(30)
                ->post($this->getApiEndpoint($integration), $this->buildPayload($mappedData));

            $duration = (int) ((microtime(true) - $startTime) * 1000);

            return ApiWriteResult::fromResponse($response, $duration);
        } catch (ConnectionException $e) {
            $duration = (int) ((microtime(true) - $startTime) * 1000);

            return ApiWriteResult::failure(
                error: 'Connection failed: '.$e->getMessage(),
                errorCode: 'CONNECTION_ERROR',
                duration: $duration,
            );
        } catch (Exception $e) {
            $duration = (int) ((microtime(true) - $startTime) * 1000);

            return ApiWriteResult::failure(
                error: $e->getMessage(),
                errorCode: 'UNKNOWN_ERROR',
                duration: $duration,
            );
        }
    }

    /**
     * Map form fields to integration fields using field mapping configuration
     */
    public function mapFormFields(FieldMappingData $mapping, array $submissionData): array
    {
        return $this->fieldMapper->map($submissionData, $mapping);
    }

    /**
     * Test the integration connection
     */
    public function test(FormIntegration $integration): IntegrationResultData
    {
        $connection = $integration->connection;

        if ($connection && ! $this->validateConnection($connection)) {
            return IntegrationResultData::failure(
                error: 'Connection validation failed',
                errorCode: 'CONNECTION_FAILED',
            );
        }

        // Send test data
        $testData = [
            'test' => true,
            'message' => 'This is a test from FilaForms',
            'timestamp' => now()->toIso8601String(),
        ];

        $result = $this->writeData($integration, $testData);

        if ($result->success) {
            return IntegrationResultData::success(
                statusCode: $result->statusCode ?? 200,
                response: $result->response,
                duration: $result->duration,
            );
        }

        return IntegrationResultData::failure(
            error: $result->error ?? 'Test failed',
            errorCode: $result->errorCode ?? 'TEST_FAILED',
            statusCode: $result->statusCode,
            response: $result->response,
            duration: $result->duration,
        );
    }

    public function disconnect(FormIntegration $integration): void
    {
        if ($integration->connection_id) {
            $integration->update(['connection_id' => null]);
        }

        $integration->update(['config' => []]);
    }

    public function revokeConnection(IntegrationConnection $connection): void
    {
        // No-op by default — OAuth subclasses override with token revocation
    }

    public function getDefaultConfig(): array
    {
        return [];
    }

    public function validateConfig(array $config): bool
    {
        return true;
    }

    public function requiresConnection(): bool
    {
        return false;
    }

    public function requiresOAuth(): bool
    {
        return false;
    }

    public function getOAuthConfig(): ?array
    {
        return null;
    }

    public function getOAuthScopes(): array
    {
        return [];
    }

    public function refreshOAuthToken(IntegrationConnection $connection): string
    {
        throw new Exception('OAuth not supported');
    }

    public function validateConnection(IntegrationConnection $connection): bool
    {
        return true;
    }

    public function getInstanceSummary(FormIntegration $integration): ?string
    {
        return null;
    }

    public function canProcessForm(Form $form): bool
    {
        return true;
    }
}
