<?php

use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LocaleController;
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
