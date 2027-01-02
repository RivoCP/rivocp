<?php

use Illuminate\Support\Facades\Route;
use RivoCP\CrowdSec\Http\Controllers\Api\V1\CrowdSecController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('nodes', [CrowdSecController::class, 'nodes'])->name('nodes.index');
    Route::post('nodes', [CrowdSecController::class, 'storeNode'])->name('nodes.store');
    Route::post('nodes/{id}/verify', [CrowdSecController::class, 'verifyNode'])->name('nodes.verify');
    Route::get('nodes/{id}/setup', [CrowdSecController::class, 'setupNode'])->name('nodes.setup');
    Route::get('nodes/{id}/live-decisions', [CrowdSecController::class, 'liveDecisions'])->name('nodes.live-decisions');

    Route::get('decisions', [CrowdSecController::class, 'decisions'])->name('decisions.index');
    Route::post('decisions', [CrowdSecController::class, 'storeDecision'])->name('decisions.store');
    Route::delete('decisions/{id}', [CrowdSecController::class, 'destroyDecision'])->name('decisions.destroy');

    Route::get('allowlists', [CrowdSecController::class, 'allowlists'])->name('allowlists.index');
    Route::post('allowlists', [CrowdSecController::class, 'storeAllowlist'])->name('allowlists.store');
    Route::delete('allowlists/{id}', [CrowdSecController::class, 'destroyAllowlist'])->name('allowlists.destroy');
});

// Short-lived Bearer token authenticated auto-enrollment endpoint for external crowdsec-node-agent hosts
Route::middleware('throttle:30,1')->group(function () {
    Route::post('api/agents/enroll', [CrowdSecController::class, 'enrollAgent'])->name('agents.enroll');
    Route::post('agents/enroll', [CrowdSecController::class, 'enrollAgent'])->name('agents.enroll.short');
});
