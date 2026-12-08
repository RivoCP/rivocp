<?php

use App\Models\DockerStack;
use App\Services\DatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::get('/stacks', function (Request $request) {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Admin privileges required.');
        }

        return response()->json([
            'data' => DockerStack::query()->orderBy('stack_name')->get(),
        ]);
    });

    Route::post('/stacks/{stack}/redeploy', function (Request $request, DockerStack $stack) {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Admin privileges required.');
        }

        if (Schema::hasTable('rivo_docker_deployments')) {
            DB::table('rivo_docker_deployments')->insert([
                'stack_id' => (int) $stack->id,
                'server_id' => (int) ($stack->server_id ?: 1),
                'trigger_type' => 'api',
                'triggered_by' => (string) ($request->user()?->username ?? 'api'),
                'status' => 'queued',
                'compose_snapshot' => (string) $stack->compose_yaml,
                'created_at' => now(),
            ]);
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_stacks',
                action: 'u',
                primaryField: 'id',
                primaryId: (int) $stack->id,
                oldRecord: [],
                newRecord: array_merge($stack->toArray(), ['action_trigger' => 'redeploy']),
                serverId: (int) ($stack->server_id ?: 1),
            );
        }

        return response()->json(['status' => 'queued', 'stack' => $stack->stack_name]);
    });
});
