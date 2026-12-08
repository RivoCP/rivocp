<?php

use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MailAutoconfigController;
use App\Http\Controllers\OneTimeLoginController;
use App\Http\Controllers\ThemeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/admin/login/token/{token}', [OneTimeLoginController::class, 'consume'])
    ->middleware(['web', 'throttle:10,1'])
    ->name('rivocp.login.token');

Route::post('/admin/impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.impersonation.leave');

Route::post('/admin/locale', [LocaleController::class, 'update'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.locale.update');

Route::post('/admin/theme', [ThemeController::class, 'update'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.theme.update');

// Internal NGINX auth_request endpoint for Admin-only local tools (e.g. /rspamd/)
Route::get('/_internal/admin-auth', function () {
    $user = auth()->user();
    if (! $user || ! method_exists($user, 'isAdmin') || ! $user->isAdmin()) {
        abort(403);
    }

    return response()->noContent();
})->middleware(['web']);

// Standard Mail Client Auto-Configuration (Thunderbird, Outlook, Apple iOS/macOS)
Route::get('/.well-known/autoconfig/mail/config-v1.1.xml', [MailAutoconfigController::class, 'thunderbird']);
Route::get('/mail/config-v1.1.xml', [MailAutoconfigController::class, 'thunderbird']);
Route::match(['GET', 'POST'], '/autodiscover/autodiscover.xml', [MailAutoconfigController::class, 'outlook'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
Route::get('/mail/apple-profile/{domain}.mobileconfig', [MailAutoconfigController::class, 'appleProfile'])
    ->where('domain', '[a-zA-Z0-9.-]+')
    ->name('rivocp.mail.apple-profile');
