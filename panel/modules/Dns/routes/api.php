<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Dns\Http\Controllers\Api\V1\DnsController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('zones', [DnsController::class, 'zones'])->name('zones.index');
    Route::post('zones', [DnsController::class, 'storeZone'])->name('zones.store');
    Route::get('zones/{zoneId}/records', [DnsController::class, 'records'])->name('records.index');
    Route::post('zones/{zoneId}/records', [DnsController::class, 'storeRecord'])->name('records.store');
});
