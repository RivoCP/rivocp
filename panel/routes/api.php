<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ClusterController;
use App\Http\Controllers\Api\V1\MonitorController;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\Route;

// Public token issuance endpoint (Sanctum Bearer)
Route::post('v1/auth/token', [AuthController::class, 'token'])->name('api.v1.auth.token');

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::delete('auth/token', [AuthController::class, 'revoke'])->name('auth.revoke');

    Route::get('modules', [ClusterController::class, 'modules'])->name('modules.index');
    Route::get('servers', [ClusterController::class, 'servers'])->name('servers.index');

    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::delete('clients/{id}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('monitor/datalog', [MonitorController::class, 'datalog'])->name('monitor.datalog');
    Route::get('monitor/logs', [MonitorController::class, 'logs'])->name('monitor.logs');
});

app(ModuleRegistry::class)->registerApiRoutes();
