<?php

use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::post('/admin/impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.impersonation.leave');

Route::post('/admin/locale', [LocaleController::class, 'update'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.locale.update');
