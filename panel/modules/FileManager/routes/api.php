<?php

use Illuminate\Support\Facades\Route;
use RivoCP\FileManager\Http\Controllers\Api\V1\FileManagerController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('instances', [FileManagerController::class, 'instances'])->name('instances.index');
    Route::post('instances', [FileManagerController::class, 'storeInstance'])->name('instances.store');
    Route::put('instances/{id}', [FileManagerController::class, 'updateInstance'])->name('instances.update');
    Route::delete('instances/{id}', [FileManagerController::class, 'destroyInstance'])->name('instances.destroy');
    Route::get('instances/{id}/config', [FileManagerController::class, 'config'])->name('instances.config');
    Route::post('instances/{id}/rotate-secret', [FileManagerController::class, 'rotateSecret'])->name('instances.rotate-secret');

    Route::post('sso/launch/{domainId}', [FileManagerController::class, 'launchSso'])->name('sso.launch');
    Route::get('sso/logs', [FileManagerController::class, 'ssoLogs'])->name('sso.logs');
});
