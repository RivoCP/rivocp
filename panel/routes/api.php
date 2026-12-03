<?php

use App\Http\Controllers\Api\V1\ClusterController;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    Route::get('modules', [ClusterController::class, 'modules'])->name('modules.index');
    Route::get('servers', [ClusterController::class, 'servers'])->name('servers.index');
});

app(ModuleRegistry::class)->registerApiRoutes();
