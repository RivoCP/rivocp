<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Database\Http\Controllers\Api\V1\DatabaseController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('databases', [DatabaseController::class, 'index'])->name('databases.index');
    Route::post('databases', [DatabaseController::class, 'store'])->name('databases.store');
    Route::delete('databases/{id}', [DatabaseController::class, 'destroy'])->name('databases.destroy');

    // Multi-Engine Database Instances (MariaDB/MySQL, PostgreSQL, Valkey/Redis, MongoDB)
    Route::get('instances', [DatabaseController::class, 'instances'])->name('instances.index');
    Route::post('instances', [DatabaseController::class, 'storeInstance'])->name('instances.store');
    Route::get('instances/{id}/connection', [DatabaseController::class, 'instanceConnection'])->name('instances.connection');
    Route::delete('instances/{id}', [DatabaseController::class, 'destroyInstance'])->name('instances.destroy');
});
