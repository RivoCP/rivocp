<?php

use App\Http\Controllers\ImpersonationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::post('/admin/impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware(['web', 'auth'])
    ->name('rivocp.impersonation.leave');
