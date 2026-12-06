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
        if (Schema::hasTable('rivo_update_jobs')) {
            $asyncPending += DB::table('rivo_update_jobs')->whereIn('status', ['pending', 'running'])->count();
        }
        if (Schema::hasTable('rivo_security_audits')) {
            $asyncPending += DB::table('rivo_security_audits')->whereIn('status', ['pending', 'running'])->count();
        }
        if (Schema::hasTable('rivo_server_operations')) {
            $asyncPending += DB::table('rivo_server_operations')->whereIn('status', ['pending', 'queued', 'running'])->count();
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
