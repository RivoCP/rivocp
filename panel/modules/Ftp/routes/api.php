<?php

use Illuminate\Support\Facades\Route;
use RivoCP\Ftp\Http\Controllers\Api\V1\FtpUserController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('users', [FtpUserController::class, 'index'])->name('users.index');
    Route::post('users', [FtpUserController::class, 'store'])->name('users.store');
    Route::delete('users/{id}', [FtpUserController::class, 'destroy'])->name('users.destroy');

    // Modern File Transfer Accounts (Pure-FTPd FTPS + OpenSSH internal-sftp Chroot)
    Route::get('accounts', [FtpUserController::class, 'accounts'])->name('accounts.index');
    Route::post('accounts', [FtpUserController::class, 'storeAccount'])->name('accounts.store');
    Route::get('accounts/{id}/config', [FtpUserController::class, 'accountConfig'])->name('accounts.config');
    Route::delete('accounts/{id}', [FtpUserController::class, 'destroyAccount'])->name('accounts.destroy');
});
