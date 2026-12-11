<?php

namespace App\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class PendingJobsIndicator extends Component
{
    public bool $drawerOpen = false;

    public function toggleDrawer(): void
    {
        $this->drawerOpen = ! $this->drawerOpen;
    }

    public function getQueueStats(): array
    {
        if (! auth()->user()?->isAdmin()) {
            return ['visible' => false, 'total' => 0, 'datalog' => 0, 'async' => 0, 'failed' => 0];
        }

        $datalogPending = 0;
        if (Schema::hasTable('sys_datalog') && Schema::hasTable('server')) {
            $servers = DB::table('server')->where('active', 1)->get(['server_id', 'updated']);
            foreach ($servers as $srv) {
                $datalogPending += DB::table('sys_datalog')
                    ->where('datalog_id', '>', (int) ($srv->updated ?? 0))
                    ->where(function ($q) use ($srv): void {
                        $q->where('server_id', (int) $srv->server_id)->orWhere('server_id', 0);
                    })
                    ->count();
            }
        }

        $asyncPending = 0;
        $failedRecent = 0;
        foreach ([
            ['rivo_update_jobs', ['pending', 'running']],
            ['rivo_security_audits', ['pending', 'running']],
            ['rivo_server_operations', ['pending', 'queued', 'running']],
        ] as [$table, $states]) {
            try {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                    $asyncPending += DB::table($table)->whereIn('status', $states)->count();
                    $failedRecent += DB::table($table)
                        ->where('status', 'failed')
                        ->where('updated_at', '>=', now()->subHours(2))
                        ->count();
                }
            } catch (\Throwable) {
                // Fail-open: topbar indicator must never break page rendering
            }
        }

        return [
            'visible' => true,
            'total' => $datalogPending + $asyncPending,
            'datalog' => $datalogPending,
            'async' => $asyncPending,
            'failed' => $failedRecent,
        ];
    }

    /**
     * @return array<int, array{source: string, title: string, status: string, detail: string, time: string, ts: int}>
     */
    public function getRecentJobs(): array
    {
        if (! $this->drawerOpen || ! auth()->user()?->isAdmin()) {
            return [];
        }

        $items = [];

        try {
            if (Schema::hasTable('sys_datalog') && Schema::hasTable('server')) {
                $serverUpdated = DB::table('server')->pluck('updated', 'server_id')->map(fn ($v): int => (int) $v)->all();
                $rows = DB::table('sys_datalog')
                    ->orderByDesc('datalog_id')
                    ->limit(12)
                    ->get(['datalog_id', 'server_id', 'dbtable', 'action', 'tstamp', 'status', 'error']);

                $actionMap = ['i' => 'Erstellt', 'u' => 'Aktualisiert', 'd' => 'Gelöscht'];
                foreach ($rows as $row) {
                    $srvId = (int) ($row->server_id ?? 1);
                    $cursor = $serverUpdated[$srvId] ?? max($serverUpdated ?: [0]);
                    $isPending = (int) $row->datalog_id > $cursor;
                    $err = trim((string) ($row->error ?? ''));
                    $status = $err !== '' ? 'failed' : ($isPending ? 'pending' : 'done');
                    $ts = (int) ($row->tstamp ?? 0);

                    $items[] = [
                        'source' => 'datalog',
                        'title' => ($actionMap[$row->action] ?? strtoupper((string) $row->action)) . ': ' . (string) $row->dbtable,
                        'status' => $status,
                        'detail' => $err !== '' ? $err : ('Datalog #' . $row->datalog_id),
                        'time' => $ts > 0 ? date('H:i:s', $ts) : '—',
                        'ts' => $ts,
                    ];
                }
            }
        } catch (\Throwable) {
        }

        try {
            if (Schema::hasTable('rivo_server_operations')) {
                $ops = DB::table('rivo_server_operations')
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                foreach ($ops as $op) {
                    $st = strtolower((string) ($op->status ?? 'queued'));
                    $normalized = match ($st) {
                        'done', 'completed', 'success' => 'done',
                        'failed', 'error' => 'failed',
                        'running' => 'running',
                        default => 'pending',
                    };
                    $ts = $op->updated_at ? strtotime((string) $op->updated_at) : time();
                    $detail = trim((string) ($op->error_message ?? $op->output ?? ''));
                    if ($detail === '') {
                        $detail = 'Operation #' . ($op->id ?? '?');
                    }

                    $items[] = [
                        'source' => 'operation',
                        'title' => 'Agent: ' . str_replace('_', ' ', (string) ($op->operation ?? $op->type ?? 'Task')),
                        'status' => $normalized,
                        'detail' => mb_strimwidth($detail, 0, 120, '…'),
                        'time' => date('H:i:s', (int) $ts),
                        'ts' => (int) $ts,
                    ];
                }
            }
        } catch (\Throwable) {
        }

        usort($items, fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);

        return array_slice($items, 0, 12);
    }

    public function render()
    {
        return view('livewire.pending-jobs-indicator', [
            'stats' => $this->getQueueStats(),
            'recentJobs' => $this->getRecentJobs(),
        ]);
    }
}
