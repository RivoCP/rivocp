<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RivoCP\GitHub\Services\GitHubWebhookProcessor;

// Public HMAC-SHA256 verified GitHub Webhook endpoint (Docker & Website Auto-Deploy)
Route::post('/webhooks/{deploymentId}', function (Request $request, int $deploymentId) {
    $res = app(GitHubWebhookProcessor::class)->handleDeploymentWebhook(
        deploymentId: $deploymentId,
        rawBody: (string) $request->getContent(),
        signatureHeader: (string) $request->header('X-Hub-Signature-256', ''),
        eventName: (string) $request->header('X-GitHub-Event', 'push'),
        deliveryId: (string) $request->header('X-GitHub-Delivery', ''),
    );

    return response()->json($res['body'], $res['http_status']);
})->middleware(['throttle:30,1'])->whereNumber('deploymentId')->name('api.v1.github.webhook');

// Authenticated Admin API endpoints
Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('/connections', function (Request $request) {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Admin privileges required.');
        }

        $rows = Schema::hasTable('rivo_github_connections')
            ? DB::table('rivo_github_connections')->select(['id', 'label', 'github_login', 'repo_count', 'active', 'last_synced_at'])->get()
            : [];

        return response()->json(['data' => $rows]);
    });

    Route::get('/deployments', function (Request $request) {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Admin privileges required.');
        }

        $rows = Schema::hasTable('rivo_github_deployments')
            ? DB::table('rivo_github_deployments')
                ->select(['id', 'target_type', 'target_id', 'target_label', 'repo_full_name', 'branch', 'github_hook_id', 'last_commit_sha', 'last_status', 'last_deployed_at', 'active'])
                ->orderByDesc('id')
                ->get()
            : [];

        return response()->json(['data' => $rows]);
    });
});
