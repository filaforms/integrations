<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Storage\GoogleSheets;

use Exception;
use FilaForms\Integrations\Data\ApiWriteResult;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\Data\GoogleSheetsConfigData;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Services\OAuthTokenManager;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

/**
 * Service for interacting with Google Sheets API
 */
class GoogleSheetsService
{
    protected ?Sheets $sheetsService = null;

    public function __construct(
        protected FormIntegration $integration,
        protected OAuthTokenManager $tokenManager
    ) {}

    /**
     * Append a row to the spreadsheet
     */
    public function appendRow(GoogleSheetsConfigData $config, array $data): ApiWriteResult
    {
        try {
            $service = $this->getSheetsService();

            $range = $config->sheetName.'!A:Z';
            $values = [array_values($data)];

            $body = new ValueRange([
                'values' => $values,
            ]);

            $params = [
                'valueInputOption' => 'RAW',
            ];

            $result = $service->spreadsheets_values->append(
                $config->spreadsheetId,
                $range,
                $body,
                $params
            );

            return ApiWriteResult::success(
                response: [
                    'updated_cells' => $result->getUpdates()->getUpdatedCells(),
                    'updated_rows' => $result->getUpdates()->getUpdatedRows(),
                    'updated_range' => $result->getUpdates()->getUpdatedRange(),
                ],
            );
        } catch (Exception $exception) {
            return ApiWriteResult::failure(
                error: $exception->getMessage(),
                errorCode: 'SHEETS_API_ERROR',
            );
        }
    }

    /**
     * Test connection to Google Sheets
     */
    public function testConnection(GoogleSheetsConfigData $config): bool
    {
        try {
            $service = $this->getSheetsService();

            $spreadsheet = $service->spreadsheets->get($config->spreadsheetId);

            return ! empty($spreadsheet->getSpreadsheetId());
        } catch (Exception $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * Get header row from spreadsheet
     */
    public function getHeaders(GoogleSheetsConfigData $config): array
    {
        try {
            $service = $this->getSheetsService();
            $range = $config->sheetName.'!1:1'; // First row

            $response = $service->spreadsheets_values->get(
                $config->spreadsheetId,
                $range
            );

            $values = $response->getValues();

            return $values[0] ?? [];
        } catch (Exception $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * Get list of sheet tabs in spreadsheet
     */
    public function getSheetNames(GoogleSheetsConfigData $config): array
    {
        try {
            $service = $this->getSheetsService();
            $spreadsheet = $service->spreadsheets->get($config->spreadsheetId);

            return collect($spreadsheet->getSheets())
                ->map(fn ($sheet) => $sheet->getProperties()->getTitle())
                ->toArray();
        } catch (Exception $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * Get spreadsheet metadata
     */
    public function getSpreadsheetMetadata(GoogleSheetsConfigData $config): array
    {
        try {
            $service = $this->getSheetsService();
            $spreadsheet = $service->spreadsheets->get($config->spreadsheetId);

            return [
                'id' => $spreadsheet->getSpreadsheetId(),
                'title' => $spreadsheet->getProperties()->getTitle(),
                'url' => $spreadsheet->getSpreadsheetUrl(),
                'sheets' => collect($spreadsheet->getSheets())
                    ->map(fn ($sheet): array => [
                        'id' => $sheet->getProperties()->getSheetId(),
                        'title' => $sheet->getProperties()->getTitle(),
                        'index' => $sheet->getProperties()->getIndex(),
                    ])
                    ->toArray(),
            ];
        } catch (Exception $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * Get or create Google Sheets service instance
     */
    protected function getSheetsService(): Sheets
    {
        if ($this->sheetsService instanceof Sheets) {
            return $this->sheetsService;
        }

        $client = new Client;
        $token = $this->tokenManager->getValidToken($this->integration->connection);

        $client->setAccessToken($token);

        $this->sheetsService = new Sheets($client);

        return $this->sheetsService;
    }
}
