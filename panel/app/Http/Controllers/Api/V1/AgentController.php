<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Support\WebDomainStatusInspector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Authenticated Control-Plane API for the Go `rivocpd` Node Agent.
 *
 * Replaces raw remote MySQL connections from slave nodes with HTTPS + Sanctum
 * Bearer token endpoints for `sys_datalog` polling, job acknowledgment,
 * `monitor_data` telemetry ingestion, and `sys_remoteaction` execution.
 */
class AgentController extends Controller
{
    public function jobs(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $serverId = max(1, (int) $request->integer('server_id', 1));
        $server = Server::query()->find($serverId);
        $mirrorId = (int) ($server?->mirror_server_id ?? 0);
        $afterId = max(
            (int) $request->integer('after_id', 0),
            (int) ($server?->updated ?? 0)
        );
        $limit = max(1, min(100, (int) $request->integer('limit', 50)));

        $query = DB::table('sys_datalog')
            ->where('datalog_id', '>', $afterId)
            ->where(function ($q) use ($serverId, $mirrorId) {
                $q->where('server_id', $serverId)
                    ->orWhere('server_id', 0);
                if ($mirrorId > 0) {
                    $q->orWhere('server_id', $mirrorId);
                }
            })
            ->orderBy('datalog_id')
            ->limit($limit);

        $jobs = $query->get()->map(function ($row): array {
            $decoded = @unserialize((string) ($row->data ?? ''), ['allowed_classes' => false]);
            if (! is_array($decoded)) {
                $decoded = json_decode((string) ($row->data ?? ''), true) ?: [];
            }

            $old = is_array($decoded['old'] ?? null) ? $decoded['old'] : [];
            $new = is_array($decoded['new'] ?? null) ? $decoded['new'] : [];

            return [
                'datalog_id' => (int) $row->datalog_id,
                'server_id' => (int) $row->server_id,
                'dbtable' => (string) $row->dbtable,
                'dbidx' => (string) $row->dbidx,
                'action' => (string) $row->action,
                'old' => $old === [] ? (object) [] : $old,
                'new' => $new === [] ? (object) [] : $new,
                'tstamp' => (int) ($row->tstamp ?? 0),
            ];
        })->values()->all();

        return response()->json([
            'server_id' => $serverId,
            'last_datalog_id' => $afterId,
            'jobs' => $jobs,
        ]);
    }

    public function ackJob(Request $request, int $datalogId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:ok,error'],
            'message' => ['nullable', 'string', 'max:4000'],
        ]);

        $serverId = (int) $data['server_id'];
        $status = (string) ($data['status'] ?? 'ok');
        $message = Str::limit((string) ($data['message'] ?? ''), 1000, '...');

        DB::table('server')
            ->where('server_id', $serverId)
            ->where('updated', '<', $datalogId)
            ->update(['updated' => $datalogId]);

        $datalogRow = DB::table('sys_datalog')->where('datalog_id', $datalogId)->first();
        if ($datalogRow) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('sys_datalog', 'status')) {
                DB::table('sys_datalog')
                    ->where('datalog_id', $datalogId)
                    ->update([
                        'status' => $status === 'error' ? 'error' : 'ok',
                        'error' => $status === 'error' ? ($message !== '' ? $message : 'Agent error') : '',
                    ]);
            }

            $this->syncJobStatusFromDatalog($datalogRow, $status, $message);
        }

        if ($message !== '') {
            DB::table('sys_log')->insert([
                'server_id' => $serverId,
                'datalog_id' => $datalogId,
                'loglevel' => $status === 'error' ? 2 : 0,
                'tstamp' => time(),
                'message' => '[rivocpd] ' . $message,
            ]);
        }

        return response()->json([
            'acknowledged' => true,
            'datalog_id' => $datalogId,
            'server_id' => $serverId,
            'status' => $status,
        ]);
    }

    private function syncJobStatusFromDatalog(object $datalogRow, string $status, string $message): void
    {
        $table = (string) ($datalogRow->dbtable ?? '');
        $idx = (string) ($datalogRow->dbidx ?? '');
        if (! str_contains($idx, ':')) {
            return;
        }
        [, $idStr] = explode(':', $idx, 2);
        $recordId = (int) $idStr;
        if ($recordId <= 0) {
            return;
        }

        $finalStatus = $status === 'error' ? 'failed' : 'completed';
        $now = now()->format('Y-m-d H:i:s');

        if ($table === 'web_domain' && $status === 'ok' && \Illuminate\Support\Facades\Schema::hasTable('web_domain')) {
            $domain = trim((string) (DB::table('web_domain')->where('domain_id', $recordId)->value('domain') ?? ''));
            if ($domain !== '') {
                WebDomainStatusInspector::clearLiveTlsCache($domain);
            }

            return;
        }

        if ($table === 'rivo_update_jobs' && \Illuminate\Support\Facades\Schema::hasTable('rivo_update_jobs')) {
            DB::table('rivo_update_jobs')
                ->where('id', $recordId)
                ->whereIn('status', ['pending', 'running'])
                ->update([
                    'status' => $finalStatus,
                    'output' => $message !== '' ? $message : ($finalStatus === 'completed' ? 'Completed by rivocpd' : 'Failed in rivocpd'),
                    'completed_at' => $now,
                ]);
        } elseif ($table === 'rivo_security_audits' && \Illuminate\Support\Facades\Schema::hasTable('rivo_security_audits')) {
            DB::table('rivo_security_audits')
                ->where('id', $recordId)
                ->whereIn('status', ['pending', 'running'])
                ->update([
                    'status' => $finalStatus,
                    'summary' => $message !== '' ? substr($message, 0, 500) : ($finalStatus === 'completed' ? 'Completed by rivocpd' : 'Failed in rivocpd'),
                    'completed_at' => $now,
                ]);
        } elseif ($table === 'rivo_server_operations' && \Illuminate\Support\Facades\Schema::hasTable('rivo_server_operations')) {
            DB::table('rivo_server_operations')
                ->where('id', $recordId)
                ->whereIn('status', ['pending', 'queued', 'running'])
                ->update([
                    'status' => $finalStatus,
                    'output' => $message !== '' ? $message : ($finalStatus === 'completed' ? 'Completed by rivocpd' : 'Failed in rivocpd'),
                ]);
        }
    }

    public function ingestMonitor(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'load_1' => ['sometimes', 'numeric'],
            'load_5' => ['sometimes', 'numeric'],
            'load_15' => ['sometimes', 'numeric'],
            'up_days' => ['sometimes', 'integer', 'min:0'],
            'up_hours' => ['sometimes', 'integer', 'min:0'],
            'up_minutes' => ['sometimes', 'integer', 'min:0'],
            'os_name' => ['sometimes', 'string', 'max:128'],
            'os_version' => ['sometimes', 'string', 'max:128'],
            'mem_total_bytes' => ['sometimes', 'integer', 'min:0'],
            'mem_available_bytes' => ['sometimes', 'integer', 'min:0'],
            'mem_cached_bytes' => ['sometimes', 'integer', 'min:0'],
            'services' => ['sometimes', 'array'],
            'disks' => ['sometimes', 'array'],
        ]);

        $serverId = (int) $data['server_id'];
        $now = time();

        $entries = [
            'server_load' => [
                'load_1' => (string) ($data['load_1'] ?? '0.00'),
                'load_5' => (string) ($data['load_5'] ?? '0.00'),
                'load_15' => (string) ($data['load_15'] ?? '0.00'),
                'up_days' => (int) ($data['up_days'] ?? 0),
                'up_hours' => (int) ($data['up_hours'] ?? 0),
                'up_minutes' => (int) ($data['up_minutes'] ?? 0),
            ],
            'os_info' => [
                'name' => (string) ($data['os_name'] ?? 'Linux'),
                'version' => (string) ($data['os_version'] ?? ''),
            ],
            'mem_usage' => [
                'MemTotal' => (int) ($data['mem_total_bytes'] ?? 0),
                'MemAvailable' => (int) ($data['mem_available_bytes'] ?? 0),
                'Cached' => (int) ($data['mem_cached_bytes'] ?? 0),
                'Buffers' => 0,
            ],
        ];

        if (isset($data['services']) && is_array($data['services'])) {
            $entries['services'] = $data['services'];
        }
        if (isset($data['disks']) && is_array($data['disks'])) {
            $entries['disk_usage'] = $data['disks'];
        }

        foreach ($entries as $type => $payload) {
            DB::table('monitor_data')
                ->where('server_id', $serverId)
                ->where('type', $type)
                ->delete();

            DB::table('monitor_data')->insert([
                'server_id' => $serverId,
                'type' => $type,
                'created' => $now,
                'data' => serialize($payload),
                'state' => 'ok',
            ]);
        }

        return response()->json([
            'ingested' => true,
            'server_id' => $serverId,
            'types' => array_keys($entries),
        ]);
    }

    /**
     * POST /api/v1/agent/security-audits/{auditId}
     * Receives parsed Lynis, Trivy, or testssl.sh results from rivocpd.
     */
    public function ingestSecurityAudit(Request $request, int $auditId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:running,completed,failed'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'grade' => ['nullable', 'string', 'max:8'],
            'critical_count' => ['sometimes', 'integer', 'min:0'],
            'high_count' => ['sometimes', 'integer', 'min:0'],
            'medium_count' => ['sometimes', 'integer', 'min:0'],
            'low_count' => ['sometimes', 'integer', 'min:0'],
            'summary' => ['sometimes', 'string', 'max:512'],
            'findings' => ['sometimes', 'array'],
        ]);

        $updated = DB::table('rivo_security_audits')
            ->where('id', $auditId)
            ->update([
                'status' => $data['status'],
                'score' => $data['score'] ?? null,
                'grade' => $data['grade'] ?? null,
                'critical_count' => (int) ($data['critical_count'] ?? 0),
                'high_count' => (int) ($data['high_count'] ?? 0),
                'medium_count' => (int) ($data['medium_count'] ?? 0),
                'low_count' => (int) ($data['low_count'] ?? 0),
                'summary' => (string) ($data['summary'] ?? ''),
                'findings_json' => isset($data['findings']) ? json_encode($data['findings'], JSON_UNESCAPED_SLASHES) : null,
                'completed_at' => in_array($data['status'], ['completed', 'failed'], true) ? now() : null,
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Security audit not found.'], 404);
        }

        return response()->json([
            'updated' => true,
            'audit_id' => $auditId,
            'status' => $data['status'],
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless((bool) $request->user()?->isAdmin(), 403, 'Admin or Agent token required.');
    }
}
