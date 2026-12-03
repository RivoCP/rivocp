<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Ftp\Http\Controllers\Api\V1\FtpUserController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('users', [FtpUserController::class, 'index'])->name('users.index');
    Route::post('users', [FtpUserController::class, 'store'])->name('users.store');
    Route::delete('users/{id}', [FtpUserController::class, 'destroy'])->name('users.destroy');
});
