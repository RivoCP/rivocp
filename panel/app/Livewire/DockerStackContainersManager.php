<?php

namespace App\Livewire;

use App\Models\DockerStack;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Docker\Services\DockerComposeSecurityChecker;
use RivoCP\Docker\Services\DockerHostInspector;

class DockerStackContainersManager extends Component
{
    public DockerStack $record;

    public string $selectedService = '';

    public string $search = '';

    public string $execService = '';

    public string $execCommand = '';

    /** @var array<int, string> */
    public array $services = [];

    /** @var array<int, array{name: string, service: string, state: string, status: string, ports: string}> */
    public array $containers = [];

    public string $logs = '';

    public function mount(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->services = DockerComposeSecurityChecker::extractServiceNames((string) ($this->record->compose_yaml ?? ''));
        $this->execService = $this->services[0] ?? 'app';
        $this->refreshAll();
    }

    public function refreshAll(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $stack = (string) ($this->record->stack_name ?? '');
        $this->containers = DockerHostInspector::stackContainers($stack);
        $raw = DockerHostInspector::stackLogs($stack, $this->selectedService, 150);

        $needle = strtolower(trim($this->search));
        if ($needle !== '' && $raw !== '') {
            $filtered = array_filter(
                explode("\n", $raw),
                static fn (string $l): bool => str_contains(strtolower($l), $needle)
            );
            $this->logs = implode("\n", $filtered);
        } else {
            $this->logs = $raw;
        }
    }

    public function updatedSelectedService(): void
    {
        $this->refreshAll();
    }

    public function updatedSearch(): void
    {
        $this->refreshAll();
    }

    public function restartService(string $service): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        if (! preg_match('/^[a-zA-Z0-9._-]+$/', $service)) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_stacks',
                action: 'u',
                primaryField: 'id',
                primaryId: (int) $this->record->id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'stack_name' => (string) $this->record->stack_name,
                    'action_trigger' => 'restart_service',
                    'target_service' => $service,
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        Notification::make()
            ->title("Service „{$service}“ wird neu gestartet")
            ->success()
            ->send();
    }

    public function runContainerCommand(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $cmd = trim($this->execCommand);
        $svc = trim($this->execService);
        if ($cmd === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $svc)) {
            Notification::make()->title('Bitte Service und Befehl angeben')->warning()->send();

            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_exec',
                action: 'i',
                primaryField: 'stack_id',
                primaryId: (int) $this->record->id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'stack_name' => (string) $this->record->stack_name,
                    'service' => $svc,
                    'command' => $cmd,
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        $this->execCommand = '';
        Notification::make()
            ->title("Einmal-Befehl in „{$svc}“ eingereiht")
            ->body('rivocpd führt den Befehl aus und protokolliert die Ausgabe in der Auftrags-Warteschlange.')
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.docker-stack-containers-manager');
    }
}
