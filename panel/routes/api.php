<?php

use App\Http\Controllers\Api\V1\AgentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ClusterController;
use App\Http\Controllers\Api\V1\ExtensionStoreController;
use App\Http\Controllers\Api\V1\GitHubWebhookController;
use App\Http\Controllers\Api\V1\MonitorController;
use App\Http\Controllers\Api\V1\OperationsController;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use RivoCP\Mcp\Http\Controllers\McpController;

// Streamable HTTP Model Context Protocol (MCP 2025-03-26) endpoint — Bearer token authenticated & rate-limited
Route::match(['get', 'post', 'delete'], 'mcp', [McpController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('api.mcp');

// Public token issuance endpoint (Sanctum Bearer) — rate-limited against brute-force
Route::post('v1/auth/token', [AuthController::class, 'token'])
    ->middleware('throttle:10,1')
    ->name('api.v1.auth.token');
// HMAC-SHA256 verified GitHub Auto-Deploy Webhook
Route::post('v1/webhooks/github/docker/{stackName}', [GitHubWebhookController::class, 'triggerDockerStack'])
    ->middleware('throttle:30,1')
    ->name('api.v1.webhooks.github.docker');

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::delete('auth/token', [AuthController::class, 'revoke'])->name('auth.revoke');

    Route::get('modules', [ClusterController::class, 'modules'])->name('modules.index');
    Route::get('extensions', [ExtensionStoreController::class, 'index'])->name('extensions.index');
    Route::post('extensions/sync', [ExtensionStoreController::class, 'sync'])->name('extensions.sync');
    Route::post('extensions/{id}/install', [ExtensionStoreController::class, 'install'])->name('extensions.install');
    Route::post('extensions/{id}/disable', [ExtensionStoreController::class, 'disable'])->name('extensions.disable');
    Route::delete('extensions/{id}', [ExtensionStoreController::class, 'uninstall'])->name('extensions.uninstall');
    Route::get('servers', [ClusterController::class, 'servers'])->name('servers.index');

    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::delete('clients/{id}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('monitor/datalog', [MonitorController::class, 'datalog'])->name('monitor.datalog');
    Route::get('monitor/logs', [MonitorController::class, 'logs'])->name('monitor.logs');

    // Go rivocpd Node Agent Control-Plane API
    Route::get('agent/jobs', [AgentController::class, 'jobs'])->name('agent.jobs');
    Route::post('agent/jobs/{datalogId}/ack', [AgentController::class, 'ackJob'])->name('agent.jobs.ack');
    Route::post('agent/monitor', [AgentController::class, 'ingestMonitor'])->name('agent.monitor');
    Route::post('agent/security-audits/{auditId}', [AgentController::class, 'ingestSecurityAudit'])->name('agent.security-audits.ingest');

    Route::get('operations/servers', [OperationsController::class, 'serverOperations'])->name('operations.servers');
    Route::put('operations/servers/{serverId}', [OperationsController::class, 'upsertServerOperation'])->name('operations.servers.upsert');
    Route::get('operations/mail-hardening', [OperationsController::class, 'mailHardening'])->name('operations.mail-hardening');
    Route::get('operations/backup-targets', [OperationsController::class, 'backupTargets'])->name('operations.backup-targets');
    Route::post('operations/backup-targets', [OperationsController::class, 'storeBackupTarget'])->name('operations.backup-targets.store');
    Route::get('operations/migrations', [OperationsController::class, 'clusterMigrations'])->name('operations.migrations');
    Route::post('operations/migrations', [OperationsController::class, 'queueMigration'])->name('operations.migrations.store');
});

app(ModuleRegistry::class)->registerApiRoutes();
