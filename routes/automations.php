<?php

declare(strict_types=1);

use FilaForms\Integrations\Http\Controllers\AutomationWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api', 'auth:api'])
    ->prefix('api/filaforms/automations')
    ->name('filaforms.automations.')
    ->group(function () {
        Route::get('/forms', [AutomationWebhookController::class, 'forms'])->name('forms');
        Route::post('/subscribe', [AutomationWebhookController::class, 'subscribe'])->name('subscribe');
        Route::delete('/unsubscribe/{id}', [AutomationWebhookController::class, 'unsubscribe'])->name('unsubscribe');
        Route::get('/submissions', [AutomationWebhookController::class, 'submissions'])->name('submissions');
        Route::get('/auth/test', [AutomationWebhookController::class, 'testAuth'])->name('auth.test');
    });
