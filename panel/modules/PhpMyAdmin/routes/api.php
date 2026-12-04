<?php

use Illuminate\Support\Facades\Route;
use RivoCP\PhpMyAdmin\Http\Controllers\Api\V1\PhpMyAdminController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('instances', [PhpMyAdminController::class, 'instances'])->name('instances.index');
    Route::post('instances', [PhpMyAdminController::class, 'storeInstance'])->name('instances.store');
    Route::put('instances/{id}', [PhpMyAdminController::class, 'updateInstance'])->name('instances.update');
    Route::delete('instances/{id}', [PhpMyAdminController::class, 'destroyInstance'])->name('instances.destroy');
    Route::get('instances/{id}/config', [PhpMyAdminController::class, 'config'])->name('instances.config');
    Route::post('instances/{id}/rotate-secrets', [PhpMyAdminController::class, 'rotateSecrets'])->name('instances.rotate-secrets');

    Route::post('sso/launch/{databaseId}', [PhpMyAdminController::class, 'launchSso'])->name('sso.launch');
    Route::get('sso/logs', [PhpMyAdminController::class, 'ssoLogs'])->name('sso.logs');
});
