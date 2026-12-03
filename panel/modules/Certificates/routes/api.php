<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Certificates\Http\Controllers\Api\V1\CertificateController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/', [CertificateController::class, 'index'])->name('index');
    Route::post('/', [CertificateController::class, 'store'])->name('store');
    Route::get('/{id}/acme-commands', [CertificateController::class, 'acmeCommands'])->name('acme-commands');
    Route::delete('/{id}', [CertificateController::class, 'destroy'])->name('destroy');
});
