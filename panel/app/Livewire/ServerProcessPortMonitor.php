<?php

namespace App\Livewire;

use App\Services\DatalogService;
use App\Services\SystemInspectorService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ServerProcessPortMonitor extends Component
{
    public int $serverId = 1;

    public string $viewTab = 'ports';

    public string $search = '';

    public function killProcess(int $pid): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if ($pid <= 1) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_system_ops',
                action: 'u',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: [
                    'server_id' => $this->serverId,
                    'operation' => 'process_kill',
                    'pid' => $pid,
                ],
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title("SIGTERM für PID {$pid} eingereiht")
            ->body('rivocpd beendet den Prozess kontrolliert.')
            ->warning()
            ->send();
    }

    public function render()
    {
        $ports = SystemInspectorService::listeningPorts();
        $processes = SystemInspectorService::topProcesses(40);
        $q = mb_strtolower(trim($this->search));

        if ($q !== '') {
            $ports = array_values(array_filter($ports, static fn (array $p): bool => str_contains(mb_strtolower($p['process'].' '.$p['bind'].' '.$p['port']), $q)));
            $processes = array_values(array_filter($processes, static fn (array $p): bool => str_contains(mb_strtolower($p['comm'].' '.$p['user'].' '.$p['args'].' '.$p['pid']), $q)));
        }

        return view('livewire.server-process-port-monitor', [
            'ports' => $ports,
            'processes' => $processes,
            'warningsCount' => count(array_filter($ports, static fn (array $p): bool => $p['warning'])),
        ]);
    }
}
