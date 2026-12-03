<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Dns\Http\Controllers\Api\V1\DnsController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('zones', [DnsController::class, 'zones'])->name('zones.index');
    Route::post('zones', [DnsController::class, 'storeZone'])->name('zones.store');
    Route::delete('zones/{zoneId}', [DnsController::class, 'destroyZone'])->name('zones.destroy');

    Route::get('zones/{zoneId}/records', [DnsController::class, 'records'])->name('records.index');
    Route::post('zones/{zoneId}/records', [DnsController::class, 'storeRecord'])->name('records.store');
    Route::delete('records/{id}', [DnsController::class, 'destroyRecord'])->name('records.destroy');

    // Pluggable DNS Providers & Optional Cloudflare Integration
    Route::get('providers', [DnsController::class, 'providers'])->name('providers.index');
    Route::post('providers', [DnsController::class, 'storeProvider'])->name('providers.store');
    Route::post('providers/{id}/verify', [DnsController::class, 'verifyProvider'])->name('providers.verify');
    Route::get('providers/{id}/remote-zones', [DnsController::class, 'remoteZones'])->name('providers.remote-zones');
    Route::post('providers/{providerId}/cloudflare/import', [DnsController::class, 'importCloudflareZone'])->name('providers.cloudflare.import');

    Route::post('zones/{zoneId}/cloudflare/bind', [DnsController::class, 'bindCloudflareZone'])->name('zones.cloudflare.bind');
    Route::post('zones/{zoneId}/cloudflare/sync', [DnsController::class, 'syncCloudflareZone'])->name('zones.cloudflare.sync');
});
