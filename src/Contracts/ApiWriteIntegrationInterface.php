<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Contracts;

use FilaForms\Integrations\Data\ApiWriteResult;
use FilaForms\Integrations\Data\FieldMappingData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;

/**
 * Interface for integrations that write data to external APIs
 *
 * This interface supports OAuth-based integrations that send form data
 * to external services like CRM systems, storage platforms, and email
 * marketing tools. Includes field mapping support.
 */
interface ApiWriteIntegrationInterface extends IntegrationInterface
{
    /**
     * Get OAuth scopes required for this integration
     *
     * @return array<string>
     */
    public function getOAuthScopes(): array;

    /**
     * Refresh an expired OAuth token
     *
     * Returns the new access token.
     */
    public function refreshOAuthToken(IntegrationConnection $connection): string;

    /**
     * Write mapped data to the external API
     *
     * @param  array<string, mixed>  $mappedData  Data after field mapping transformation
     */
    public function writeData(
        FormIntegration $integration,
        array $mappedData
    ): ApiWriteResult;

    /**
     * Get the field mapping schema for this integration
     *
     * Returns array of available target fields with labels.
     * Example for Salesforce:
     * [
     *     'FirstName' => 'First Name',
     *     'LastName' => 'Last Name',
     *     'Email' => 'Email Address',
     * ]
     *
     * @return array<string, string> field_name => field_label
     */
    public function getFieldMappingSchema(): array;

    /**
     * Validate that the connection to the external API is working
     *
     * This should make a lightweight API call to verify credentials.
     */
    public function validateConnection(IntegrationConnection $connection): bool;

    /**
     * Get authentication headers for API requests
     *
     * @return array<string, string>
     */
    public function getAuthHeaders(IntegrationConnection $connection): array;

    /**
     * Map form fields to integration fields using field mapping configuration
     *
     * @param  array<string, mixed>  $submissionData
     * @return array<string, mixed>
     */
    public function mapFormFields(
        FieldMappingData $mapping,
        array $submissionData
    ): array;
}
