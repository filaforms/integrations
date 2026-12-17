<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Storage\GoogleSheets\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Configuration data for Google Sheets integration
 */
#[MapName(SnakeCaseMapper::class)]
class GoogleSheetsConfigData extends Data
{
    public function __construct(
        /** Spreadsheet ID from URL */
        public string $spreadsheetId,

        /** Sheet name/tab to write to */
        public string $sheetName = 'Sheet1',

        /** Whether to include headers in first row */
        public bool $includeHeaders = true,

        /** Whether to append or replace data */
        public string $writeMode = 'append',
    ) {}
}
