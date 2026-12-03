<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Mail\Http\Controllers\Api\V1\MailController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('domains', [MailController::class, 'domains'])->name('domains.index');
    Route::post('domains', [MailController::class, 'storeDomain'])->name('domains.store');
    Route::delete('domains/{id}', [MailController::class, 'destroyDomain'])->name('domains.destroy');

    // Modern Mail Security, Auto-DKIM & Central PTR DNS Generation / Cloudflare Auto-Push
    Route::get('domains/{id}/security', [MailController::class, 'domainSecurity'])->name('domains.security.show');
    Route::put('domains/{id}/security', [MailController::class, 'updateDomainSecurity'])->name('domains.security.update');
    Route::get('domains/{id}/security-dns', [MailController::class, 'domainSecurityDns'])->name('domains.security.dns');
    Route::post('domains/{id}/auto-provision-dns', [MailController::class, 'autoProvisionDns'])->name('domains.auto-provision-dns');

    Route::get('users', [MailController::class, 'users'])->name('users.index');
    Route::post('users', [MailController::class, 'storeUser'])->name('users.store');
    Route::delete('users/{id}', [MailController::class, 'destroyUser'])->name('users.destroy');

    // Scoped App Passwords (IMAP / SMTP / JMAP / CalDAV / CardDAV)
    Route::get('users/{mailuserId}/app-passwords', [MailController::class, 'appPasswords'])->name('users.app-passwords.index');
    Route::post('users/{mailuserId}/app-passwords', [MailController::class, 'storeAppPassword'])->name('users.app-passwords.store');
    Route::delete('users/{mailuserId}/app-passwords/{id}', [MailController::class, 'destroyAppPassword'])->name('users.app-passwords.destroy');

    Route::get('forwardings', [MailController::class, 'forwardings'])->name('forwardings.index');
    Route::get('spamfilter-policies', [MailController::class, 'spamfilterPolicies'])->name('spamfilter-policies.index');
});
