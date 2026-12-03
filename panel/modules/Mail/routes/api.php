<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Mail\Http\Controllers\Api\V1\MailController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('domains', [MailController::class, 'domains'])->name('domains.index');
    Route::post('domains', [MailController::class, 'storeDomain'])->name('domains.store');
    Route::delete('domains/{id}', [MailController::class, 'destroyDomain'])->name('domains.destroy');

    Route::get('users', [MailController::class, 'users'])->name('users.index');
    Route::post('users', [MailController::class, 'storeUser'])->name('users.store');
    Route::delete('users/{id}', [MailController::class, 'destroyUser'])->name('users.destroy');

    Route::get('forwardings', [MailController::class, 'forwardings'])->name('forwardings.index');
    Route::get('spamfilter-policies', [MailController::class, 'spamfilterPolicies'])->name('spamfilter-policies.index');
});
