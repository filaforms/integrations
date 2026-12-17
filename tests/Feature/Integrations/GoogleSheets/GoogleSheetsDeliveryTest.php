<?php

declare(strict_types=1);

use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Data\ApiWriteResult;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\Data\GoogleSheetsConfigData;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\GoogleSheetsIntegration;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\GoogleSheetsService;
use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Support\Facades\Config;

beforeEach(function (): void {
    Config::set('filaforms-integrations.google.client_id', 'test-client-id');
    Config::set('filaforms-integrations.google.client_secret', 'test-client-secret');
    Config::set('filaforms-integrations.google.api_key', 'test-api-key');
});

function createGoogleSheetsIntegration(array $configOverrides = []): FormIntegration
{
    $defaultConfig = [
        'spreadsheet_id' => 'spreadsheet-abc123',
        'spreadsheet_title' => 'Test Spreadsheet',
        'sheet_name' => 'Sheet1',
        'selected_fields' => ['email', 'name'],
        'selected_metadata' => ['_meta_submission_id'],
    ];

    return FormIntegration::factory()
        ->forIntegration('google_sheets')
        ->withConfig(array_merge($defaultConfig, $configOverrides))
        ->create();
}

function createGoogleSheetsEventData(?string $formId = null): IntegrationEventData
{
    return new IntegrationEventData(
        type: IntegrationEvent::SUBMISSION_CREATED,
        timestamp: now()->toIso8601String(),
        formId: $formId ?? 'form_test123',
        formName: 'Test Contact Form',
        data: [
            'email' => 'jane@example.com',
            'name' => 'Jane Doe',
            'message' => 'Hello world',
        ],
        metadata: [
            'ip_address' => '203.0.113.42',
            'user_agent' => 'Mozilla/5.0',
        ],
        submissionId: 'sub_test456',
    );
}

function injectMockService(GoogleSheetsIntegration $handler, GoogleSheetsService $mockService): void
{
    $reflection = new ReflectionClass($handler);
    $property = $reflection->getProperty('service');
    $property->setAccessible(true);
    $property->setValue($handler, $mockService);
}

describe('metadata enrichment', function (): void {
    it('enriches submission data with metadata fields', function (): void {
        $event = new IntegrationEventData(
            type: IntegrationEvent::SUBMISSION_CREATED,
            timestamp: now()->toIso8601String(),
            formId: '01FORM123',
            formName: 'Test Form',
            data: ['email' => 'test@example.com'],
            metadata: [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0',
            ],
            submissionId: '01HXYZ123456789',
        );

        $googleSheets = app(GoogleSheetsIntegration::class);
        $reflection = new ReflectionClass($googleSheets);
        $method = $reflection->getMethod('enrichWithMetadata');
        $method->setAccessible(true);

        $enrichedData = $method->invoke($googleSheets, $event);

        expect($enrichedData)
            ->toHaveKey('_meta_submission_id')
            ->toHaveKey('_meta_submission_date')
            ->and($enrichedData['_meta_submission_id'])->toBe('01HXYZ123456789')
            ->and($enrichedData)->not->toHaveKey('_meta_submission_ip')
            ->and($enrichedData)->not->toHaveKey('_meta_submission_user_agent');
    });

    it('handles forms without fields gracefully', function (): void {
        $googleSheets = app(GoogleSheetsIntegration::class);
        $reflection = new ReflectionClass($googleSheets);
        $method = $reflection->getMethod('getFormFieldOptions');
        $method->setAccessible(true);

        $form = Mockery::mock(Form::class);
        $form->shouldReceive('getFormSchema')->andReturn(FormSchemaData::createEmpty());

        $options = $method->invoke($googleSheets, $form);

        expect($options)->toBeArray()->toBeEmpty();
    });

    it('generates spreadsheet column options correctly', function (): void {
        $googleSheets = app(GoogleSheetsIntegration::class);
        $reflection = new ReflectionClass($googleSheets);
        $method = $reflection->getMethod('getSpreadsheetColumns');
        $method->setAccessible(true);

        $columns = $method->invoke($googleSheets);

        expect($columns)
            ->toHaveKey('column_a')
            ->toHaveKey('column_z')
            ->and($columns['column_a'])->toBe('Column A')
            ->and($columns['column_z'])->toBe('Column Z')
            ->and(count($columns))->toBe(26);
    });
});

describe('delivery', function (): void {
    it('appends row to spreadsheet with selected fields', function (): void {
        $integration = createGoogleSheetsIntegration();
        $eventData = createGoogleSheetsEventData((string) $integration->form_id);

        $mockService = Mockery::mock(GoogleSheetsService::class);
        $mockService->shouldReceive('appendRow')
            ->once()
            ->withArgs(function (GoogleSheetsConfigData $config, array $data): bool {
                return $config->spreadsheetId === 'spreadsheet-abc123'
                    && $config->sheetName === 'Sheet1'
                    && $data === ['jane@example.com', 'Jane Doe', 'sub_test456'];
            })
            ->andReturn(ApiWriteResult::success(
                response: [
                    'updated_cells' => 3,
                    'updated_rows' => 1,
                    'updated_range' => 'Sheet1!A2:C2',
                ],
            ));

        $handler = app(GoogleSheetsIntegration::class);
        injectMockService($handler, $mockService);

        $result = $handler->handle($eventData, $integration);

        expect($result->success)->toBeTrue();
        expect($result->response['updated_rows'])->toBe(1);
    });

    it('filters data to only include selected fields and metadata', function (): void {
        $integration = createGoogleSheetsIntegration([
            'selected_fields' => ['email'],
            'selected_metadata' => ['_meta_submission_id'],
        ]);
        $eventData = createGoogleSheetsEventData((string) $integration->form_id);

        $mockService = Mockery::mock(GoogleSheetsService::class);
        $mockService->shouldReceive('appendRow')
            ->once()
            ->withArgs(function (GoogleSheetsConfigData $config, array $data): bool {
                return count($data) === 2
                    && $data[0] === 'jane@example.com'
                    && $data[1] === 'sub_test456';
            })
            ->andReturn(ApiWriteResult::success(response: ['updated_rows' => 1]));

        $handler = app(GoogleSheetsIntegration::class);
        injectMockService($handler, $mockService);

        $result = $handler->handle($eventData, $integration);

        expect($result->success)->toBeTrue();
    });

    it('records failure when API returns error', function (): void {
        $integration = createGoogleSheetsIntegration();
        $eventData = createGoogleSheetsEventData((string) $integration->form_id);

        $mockService = Mockery::mock(GoogleSheetsService::class);
        $mockService->shouldReceive('appendRow')
            ->once()
            ->andReturn(ApiWriteResult::failure(
                error: 'The caller does not have permission',
                errorCode: 'SHEETS_API_ERROR',
                statusCode: 403,
            ));

        $handler = app(GoogleSheetsIntegration::class);
        injectMockService($handler, $mockService);

        $result = $handler->handle($eventData, $integration);

        expect($result->success)->toBeFalse();
        expect($result->error)->toBe('The caller does not have permission');
        expect($result->errorCode)->toBe('SHEETS_API_ERROR');
    });

    it('catches exceptions and returns integration error', function (): void {
        $integration = createGoogleSheetsIntegration();
        $eventData = createGoogleSheetsEventData((string) $integration->form_id);

        $mockService = Mockery::mock(GoogleSheetsService::class);
        $mockService->shouldReceive('appendRow')
            ->once()
            ->andThrow(new Exception('Token expired'));

        $handler = app(GoogleSheetsIntegration::class);
        injectMockService($handler, $mockService);

        $result = $handler->handle($eventData, $integration);

        expect($result->success)->toBeFalse();
        expect($result->error)->toBe('Token expired');
        expect($result->errorCode)->toBe('INTEGRATION_ERROR');
    });

    it('validates config requires spreadsheet_id and selected_fields', function (): void {
        $handler = app(GoogleSheetsIntegration::class);

        expect($handler->validateConfig([]))->toBeFalse();
        expect($handler->validateConfig(['spreadsheet_id' => 'abc']))->toBeFalse();
        expect($handler->validateConfig(['selected_fields' => ['email']]))->toBeFalse();
        expect($handler->validateConfig([
            'spreadsheet_id' => 'abc',
            'selected_fields' => ['email'],
        ]))->toBeTrue();
    });
});
