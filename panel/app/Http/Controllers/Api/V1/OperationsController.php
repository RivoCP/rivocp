<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BackupTarget;
use App\Models\ClusterMigration;
use App\Models\MailServerHardening;
use App\Models\ServerOperation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function serverOperations(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json(['data' => ServerOperation::query()->orderBy('server_id')->get()]);
    }

    public function upsertServerOperation(Request $request, int $serverId): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'graceful_reload_web' => 'sometimes|in:y,n',
            'fpm_test_before_reload' => 'sometimes|in:y,n',
            'cluster_cron_jitter_sec' => 'sometimes|integer|min:0|max:30',
            'unified_fpm_socket_dir' => 'sometimes|in:y,n',
            'harden_www_perms_0751' => 'sometimes|in:y,n',
            'bind_rate_limit_rps' => 'sometimes|integer|min:0|max:1000',
            'bind_recursion_local_only' => 'sometimes|in:y,n',
            'bind_dnssec_auto_policy' => 'sometimes|in:y,n',
            'cron_profiling_enabled' => 'sometimes|in:y,n',
            'disabled_monitor_crons' => 'sometimes|array',
            'hide_docroot_for_clients' => 'sometimes|in:y,n',
        ]);

        $record = ServerOperation::query()->updateOrCreate(
            ['server_id' => $serverId],
            $validated
        );

        return response()->json(['data' => $record]);
    }

    public function mailHardening(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json(['data' => MailServerHardening::query()->orderBy('server_id')->get()]);
    }

    public function backupTargets(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json(['data' => BackupTarget::query()->orderBy('id')->get()]);
    }

    public function storeBackupTarget(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'server_id' => 'required|integer|min:1',
            'name' => 'required|string|max:128',
            'driver' => 'required|in:borg_remote,s3,sftp',
            'repository_url' => 'required|string|max:512',
            'innodb_single_transaction' => 'sometimes|in:y,n',
            'async_execution' => 'sometimes|in:y,n',
            'mail_backup_enabled' => 'sometimes|in:y,n',
            'retention_daily' => 'sometimes|integer|min:1|max:365',
            'retention_weekly' => 'sometimes|integer|min:0|max:52',
            'retention_monthly' => 'sometimes|integer|min:0|max:60',
        ]);

        $record = BackupTarget::query()->create($validated);

        return response()->json(['data' => $record], 201);
    }

    public function clusterMigrations(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json(['data' => ClusterMigration::query()->orderByDesc('id')->get()]);
    }

    public function queueMigration(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'resource_type' => 'required|in:web_domain,database,mailbox',
            'resource_id' => 'required|integer|min:1',
            'resource_label' => 'required|string|max:255',
            'source_server_id' => 'required|integer|min:1',
            'target_server_id' => 'required|integer|min:1|different:source_server_id',
        ]);

        $migration = ClusterMigration::query()->create($validated + [
            'status' => 'queued',
            'progress_percent' => 0,
            'requested_by' => (int) $request->user()->userid,
        ]);

        DB::table('sys_remoteaction')->insert([
            'server_id' => $migration->target_server_id,
            'tstamp' => time(),
            'action_type' => 'rivo_cluster_migrate',
            'action_param' => json_encode(['migration_id' => $migration->id], JSON_UNESCAPED_SLASHES),
            'action_state' => 'pending',
            'response' => '',
        ]);

        return response()->json(['data' => $migration], 201);
    }
}
