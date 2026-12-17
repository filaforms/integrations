<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Storage\GoogleSheets\Http;

use Exception;
use FilaForms\Integrations\Models\IntegrationConnection;
use FilaForms\Integrations\Services\OAuthTokenManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Sheets Picker Controller
 *
 * Opens the Google Picker using a connected account's OAuth token.
 * Spreadsheet selection is sent back to the parent window via postMessage.
 */
class GoogleSheetsPickerController
{
    public function __construct(
        protected OAuthTokenManager $tokenManager
    ) {}

    public function show(IntegrationConnection $connection)
    {
        if ($connection->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        try {
            $accessToken = $this->tokenManager->getValidToken($connection);
        } catch (Exception $exception) {
            report($exception);

            return redirect()->route('filaforms.connections.oauth.redirect', ['connection' => $connection->id]);
        }

        if (! $this->hasRequiredScopes($accessToken)) {
            $this->tokenManager->delete($connection);

            return redirect()->route('filaforms.connections.oauth.redirect', ['connection' => $connection->id]);
        }

        $apiKey = config('filaforms-integrations.google.api_key');

        return view('filaforms-integrations::picker.google-sheets', [
            'accessToken' => $accessToken,
            'apiKey' => $apiKey,
        ]);
    }

    /**
     * Verify the token has Drive read access by making a lightweight API call.
     */
    protected function hasRequiredScopes(string $accessToken): bool
    {
        try {
            $response = Http::withToken($accessToken)
                ->get('https://www.googleapis.com/drive/v3/about', [
                    'fields' => 'user(emailAddress)',
                ]);

            if (! $response->successful()) {
                Log::error('Google Sheets scope check failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Exception $exception) {
            report($exception);

            return false;
        }
    }
}
