<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Storage\GoogleSheets;

use Exception;
use FilaForms\Core\Models\Form as CoreForm;
use FilaForms\Integrations\Concerns\HasFieldSelection;
use FilaForms\Integrations\Contracts\ApiWriteIntegrationInterface;
use FilaForms\Integrations\Data\ApiWriteResult;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Data\Integrations\IntegrationResultData;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Integrations\Shared\GenericOAuthIntegration;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\Data\GoogleSheetsConfigData;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\Filament\SpreadsheetSelectorField;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationConnection;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Google Sheets integration
 *
 * Writes form submissions to Google Sheets with OAuth authentication.
 */
class GoogleSheetsIntegration extends GenericOAuthIntegration implements ApiWriteIntegrationInterface
{
    use HasFieldSelection;

    protected ?GoogleSheetsService $service = null;

    public const KEY = 'google_sheets';

    public function getKey(): string
    {
        return static::KEY;
    }

    public function getName(): string
    {
        return 'Google Sheets';
    }

    public function getDescription(): string
    {
        return 'Send form submissions directly to Google Sheets spreadsheets';
    }

    public function getIcon(): string
    {
        return 'int-google-sheets';
    }

    public function getCategory(): IntegrationCategory
    {
        return IntegrationCategory::STORAGE;
    }

    public function onConnectionChanged(Set $set): void
    {
        $set('spreadsheet_id', null);
        $set('spreadsheet_title', null);
    }

    public function getDefaultConfig(): array
    {
        return [
            'sheet_name' => 'Sheet1',
        ];
    }

    public function getSupportedEvents(): array
    {
        return [
            IntegrationEvent::SUBMISSION_CREATED,
            IntegrationEvent::SUBMISSION_UPDATED,
        ];
    }

    protected function getApiEndpoint(FormIntegration $integration): string
    {
        $config = GoogleSheetsConfigData::from($integration->config);

        return sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s:append', $config->spreadsheetId, $config->sheetName);
    }

    public function getConfigSchema(array $context = []): array
    {
        $form = null;
        if (isset($context['form_id'])) {
            $form = CoreForm::find($context['form_id']);
        }

        $integrationId = $context['integration_id'] ?? null;
        $connectionId = $context['connection_id'] ?? null;

        if ($integrationId) {
            $integration = FormIntegration::find($integrationId);
            $connectionId ??= $integration?->connection_id;
        }

        return [
            Fieldset::make('Spreadsheet')
                ->schema([
                    SpreadsheetSelectorField::make('spreadsheet_id')
                        ->label('Google Spreadsheet')
                        ->required()
                        ->connectionId($connectionId)
                        ->columnSpanFull()
                        ->rules([
                            fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get, $integrationId): void {
                                $connId = $get('connection_id');

                                if (! $value || ! $connId) {
                                    return;
                                }

                                if ($integrationId) {
                                    $existing = FormIntegration::find($integrationId);

                                    if ($existing && $existing->config['spreadsheet_id'] === $value && $existing->connection_id === $connId) {
                                        return;
                                    }
                                }

                                $connection = IntegrationConnection::find($connId);

                                if (! $connection) {
                                    $fail('The selected account is no longer available.');

                                    return;
                                }

                                try {
                                    $token = $this->tokenManager->getValidToken($connection);

                                    $response = Http::withToken($token)
                                        ->get("https://sheets.googleapis.com/v4/spreadsheets/{$value}", [
                                            'fields' => 'spreadsheetId',
                                        ]);

                                    if (! $response->successful()) {
                                        $fail('The selected spreadsheet is not accessible with this account.');
                                    }
                                } catch (Exception $exception) {
                                    report($exception);

                                    $fail('Could not verify spreadsheet access. Please re-select the spreadsheet.');
                                }
                            },
                        ]),

                    Hidden::make('spreadsheet_title'),

                    TextInput::make('sheet_name')
                        ->label('Sheet Name')
                        ->default('Sheet1')
                        ->required()
                        ->columnSpanFull()
                        ->helperText('The tab name within the spreadsheet (e.g., "Sheet1")'),
                ]),

            Fieldset::make('Field Mapping')
                ->schema($this->getFieldMappingFormSchema($form, $context)),
        ];
    }

    /**
     * Get the field mapping form schema components
     */
    protected function getFieldMappingFormSchema(?CoreForm $form, array $context = []): array
    {
        return $this->buildFieldSelectionSchema($form, 'Choose which form fields to include in the spreadsheet');
    }

    /**
     * Get spreadsheet columns options
     *
     * @return array<string, string>
     */
    protected function getSpreadsheetColumns(): array
    {
        $columns = [];
        $letters = range('A', 'Z');

        foreach ($letters as $letter) {
            $columns['column_'.strtolower($letter)] = 'Column '.$letter;
        }

        return $columns;
    }

    public function handle(IntegrationEventData $event, FormIntegration $integration): IntegrationResultData
    {
        try {
            $config = $this->getConfig($integration->config);
            $service = $this->getService($integration);

            // Enrich submission data with metadata fields
            $enrichedData = $this->enrichWithMetadata($event);

            // Get selected fields from config
            $selectedFields = $integration->config['selected_fields'] ?? [];
            $selectedMetadata = $integration->config['selected_metadata'] ?? [];
            $allSelectedFields = array_merge($selectedFields, $selectedMetadata);

            // Filter data to only include selected fields
            $filteredData = [];
            foreach ($allSelectedFields as $fieldCode) {
                if (isset($enrichedData[$fieldCode])) {
                    $filteredData[] = $enrichedData[$fieldCode];
                }
            }

            $result = $service->appendRow($config, $filteredData);

            if ($result->success) {
                return IntegrationResultData::success(
                    statusCode: $result->statusCode,
                    response: $result->response,
                );
            }

            return IntegrationResultData::failure(
                error: $result->error ?? 'Failed to write to Google Sheets',
                errorCode: $result->errorCode ?? 'WRITE_FAILED',
            );
        } catch (Exception $exception) {
            Log::error('Google Sheets integration failed', [
                'error' => $exception->getMessage(),
                'submission_id' => $event->submissionId,
            ]);

            return IntegrationResultData::failure(
                error: $exception->getMessage(),
                errorCode: 'INTEGRATION_ERROR',
            );
        }
    }

    /**
     * Enrich submission data with metadata fields
     *
     * @return array<string, mixed>
     */
    protected function enrichWithMetadata(IntegrationEventData $event): array
    {
        $data = $event->data;

        $data['_meta_submission_id'] = $event->submissionId ?? null;
        $data['_meta_submission_date'] = $event->timestamp;

        return $data;
    }

    public function test(FormIntegration $integration): IntegrationResultData
    {
        try {
            $service = $this->getService($integration);
            $config = $this->getConfig($integration->config);

            if ($service->testConnection($config)) {
                return IntegrationResultData::success(
                    statusCode: 200,
                    response: ['message' => 'Successfully connected to Google Sheets'],
                );
            }

            return IntegrationResultData::failure(
                error: 'Failed to connect to Google Sheets',
                errorCode: 'CONNECTION_FAILED',
            );
        } catch (Exception $exception) {
            report($exception);

            return IntegrationResultData::failure(
                error: $exception->getMessage(),
                errorCode: 'TEST_FAILED',
            );
        }
    }

    public function writeData(FormIntegration $integration, array $data): ApiWriteResult
    {
        $config = $this->getConfig($integration->config);
        $service = $this->getService($integration);

        // Get selected fields from config
        $selectedFields = $integration->config['selected_fields'] ?? [];
        $selectedMetadata = $integration->config['selected_metadata'] ?? [];
        $allSelectedFields = array_merge($selectedFields, $selectedMetadata);

        // Filter data to only include selected fields
        $filteredData = [];
        foreach ($allSelectedFields as $fieldCode) {
            if (isset($data[$fieldCode])) {
                $filteredData[] = $data[$fieldCode];
            }
        }

        return $service->appendRow($config, $filteredData);
    }

    /**
     * Get the field mapping schema for the integration
     * This returns the available target fields (spreadsheet columns)
     *
     * @return array<string, string>
     */
    public function getFieldMappingSchema(): array
    {
        return $this->getSpreadsheetColumns();
    }

    public function disconnect(FormIntegration $integration): void
    {
        $config = $integration->config ?? [];
        unset($config['spreadsheet_id'], $config['spreadsheet_title']);
        $integration->update(['config' => $config]);
    }

    public function getOAuthScopes(): array
    {
        return [
            'https://www.googleapis.com/auth/spreadsheets',
            'https://www.googleapis.com/auth/drive.readonly',
            'https://www.googleapis.com/auth/userinfo.email',
        ];
    }

    public function afterOAuthCallback(IntegrationConnection $connection): void
    {
        $grantedScopes = $connection->credentials['scope'] ?? '';
        $missingScopes = $this->getMissingRequiredScopes($grantedScopes);

        if ($missingScopes !== []) {
            $this->tokenManager->delete($connection);

            Log::warning('Google OAuth missing required scopes', [
                'missing' => $missingScopes,
                'granted' => $grantedScopes,
            ]);

            throw new RuntimeException(
                'Google Sheets requires access to your spreadsheets. Please re-connect and grant all requested permissions.'
            );
        }

        $email = $this->fetchAccountEmail($connection->getAccessToken() ?? '');

        if ($email) {
            $connection->markConnected($email);
        }
    }

    /**
     * Check which required scopes are missing from the granted scopes
     *
     * @return array<int, string>
     */
    protected function getMissingRequiredScopes(string $grantedScopes): array
    {
        $granted = explode(' ', $grantedScopes);

        $required = [
            'https://www.googleapis.com/auth/spreadsheets',
            'https://www.googleapis.com/auth/drive.readonly',
        ];

        return array_values(array_diff($required, $granted));
    }

    protected function fetchAccountEmail(string $accessToken): ?string
    {
        try {
            $response = Http::withToken($accessToken)
                ->get('https://www.googleapis.com/oauth2/v2/userinfo');

            if ($response->successful()) {
                return $response->json('email');
            }
        } catch (Exception $exception) {
            Log::warning('Failed to fetch Google account email', ['error' => $exception->getMessage()]);
        }

        return null;
    }

    public function getInstanceSummary(FormIntegration $integration): ?string
    {
        $spreadsheetId = $integration->config['spreadsheet_id'] ?? null;
        $title = $integration->config['spreadsheet_title'] ?? 'spreadsheet';

        if (! $spreadsheetId) {
            return null;
        }

        $url = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/edit";

        return sprintf(
            'Submissions are synced with this <a href="%s" target="_blank" rel="noopener noreferrer" class="underline text-primary-600 dark:text-primary-400 hover:text-primary-500">spreadsheet</a>',
            e($url),
        );
    }

    protected function getOAuthBaseUrl(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2';
    }

    protected function getTokenUrl(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    protected function getClientId(): string
    {
        return config('filaforms-integrations.google.client_id', '');
    }

    protected function getClientSecret(): string
    {
        return config('filaforms-integrations.google.client_secret', '');
    }

    protected function getTokenRevokeUrl(): ?string
    {
        return 'https://oauth2.googleapis.com/revoke';
    }

    public function validateConfig(array $config): bool
    {
        return ! empty($config['spreadsheet_id'])
            && ! empty($config['selected_fields']);
    }

    protected function getConfig(array $config): GoogleSheetsConfigData
    {
        return GoogleSheetsConfigData::from($config);
    }

    protected function getService(FormIntegration $integration): GoogleSheetsService
    {
        if (! $this->service instanceof GoogleSheetsService) {
            $this->service = new GoogleSheetsService($integration, $this->tokenManager);
        }

        return $this->service;
    }
}
