<?php

declare(strict_types=1);

use FilaForms\Integrations\Http\Controllers\OAuthController;
use FilaForms\Integrations\Integrations\Payments\Stripe\Http\StripeConnectController;
use FilaForms\Integrations\Integrations\Storage\GoogleSheets\Http\GoogleSheetsPickerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('filaforms')
    ->group(function () {
        // Generic OAuth (connection-based)
        Route::prefix('connections')->group(function () {
            Route::get('/oauth/redirect/{connection}', [OAuthController::class, 'redirect'])
                ->name('filaforms.connections.oauth.redirect');
            Route::get('/oauth/callback', [OAuthController::class, 'callback'])
                ->name('filaforms.connections.oauth.callback');

            Route::post('/stripe/connect/{connection}', [StripeConnectController::class, 'connectFromConnection'])
                ->name('filaforms.connections.stripe.connect');
            Route::get('/stripe/callback', [StripeConnectController::class, 'connectionCallback'])
                ->name('filaforms.connections.stripe.callback');
        });

        // Google Sheets Picker
        Route::get('google-sheets/picker/{connection}', [GoogleSheetsPickerController::class, 'show'])
            ->name('filaforms.google-sheets.picker');
    });
