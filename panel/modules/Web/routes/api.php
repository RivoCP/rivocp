<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Web\Http\Controllers\Api\V1\PhpVersionController;
use RivoCP\Web\Http\Controllers\Api\V1\WebDomainController;
use RivoCP\Web\Http\Controllers\Api\V1\WebResourcesController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('domains', [WebDomainController::class, 'index'])->name('domains.index');
    Route::post('domains', [WebDomainController::class, 'store'])->name('domains.store');
    Route::get('domains/{id}', [WebDomainController::class, 'show'])->name('domains.show');
    Route::put('domains/{id}', [WebDomainController::class, 'update'])->name('domains.update');
    Route::delete('domains/{id}', [WebDomainController::class, 'destroy'])->name('domains.destroy');

    // Zero-Config PHP-FPM Versions
    Route::get('php-versions', [PhpVersionController::class, 'index'])->name('php-versions.index');
    Route::post('php-versions/auto-configure', [PhpVersionController::class, 'autoConfigure'])->name('php-versions.auto-configure');

    // Modern Web Stack & NGINX -> Apache2 Reverse Proxy Profiles
    Route::get('domains/{id}/profile', [WebDomainController::class, 'profile'])->name('domains.profile.show');
    Route::put('domains/{id}/profile', [WebDomainController::class, 'updateProfile'])->name('domains.profile.update');
    Route::get('domains/{id}/vhost-preview', [WebDomainController::class, 'vhostPreview'])->name('domains.vhost-preview');

    Route::get('shell-users', [WebResourcesController::class, 'shellUsers'])->name('shell-users.index');
    Route::post('shell-users', [WebResourcesController::class, 'storeShellUser'])->name('shell-users.store');

    Route::get('cron-jobs', [WebResourcesController::class, 'cronJobs'])->name('cron-jobs.index');
    Route::post('cron-jobs', [WebResourcesController::class, 'storeCronJob'])->name('cron-jobs.store');
});
