<?php

namespace App\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class PendingJobsIndicator extends Component
{
    public function getQueueStats(): array
    {
        if (! auth()->user()?->isAdmin()) {
            return ['visible' => false, 'total' => 0, 'datalog' => 0, 'async' => 0];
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
        foreach ([
            ['rivo_update_jobs', ['pending', 'running']],
            ['rivo_security_audits', ['pending', 'running']],
            ['rivo_server_operations', ['pending', 'queued', 'running']],
        ] as [$table, $states]) {
            try {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                    $asyncPending += DB::table($table)->whereIn('status', $states)->count();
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
        ];
    }

    public function render()
    {
        return view('livewire.pending-jobs-indicator', [
            'stats' => $this->getQueueStats(),
        ]);
    }
}
