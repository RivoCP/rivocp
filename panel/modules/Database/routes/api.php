<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Database\Http\Controllers\Api\V1\DatabaseController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('databases', [DatabaseController::class, 'index'])->name('databases.index');
    Route::post('databases', [DatabaseController::class, 'store'])->name('databases.store');
    Route::delete('databases/{id}', [DatabaseController::class, 'destroy'])->name('databases.destroy');
});
