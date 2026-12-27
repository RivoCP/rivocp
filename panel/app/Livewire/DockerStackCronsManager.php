<?php

namespace App\Livewire;

use App\Models\DockerStack;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Docker\Services\DockerComposeSecurityChecker;

class DockerStackCronsManager extends Component
{
    public DockerStack $record;

    public string $name = '';

    public string $service_name = 'app';

    public string $schedule = '0 3 * * *';

    public string $command = '';

    /** @var array<int, string> */
    public array $services = [];

    /** @var array<int, array<string, mixed>> */
    public array $jobs = [];

    public function mount(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->services = DockerComposeSecurityChecker::extractServiceNames((string) ($this->record->compose_yaml ?? ''));
        $this->service_name = $this->services[0] ?? 'app';
        $this->loadJobs();
    }

    public function loadJobs(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->jobs = [];
        if (! Schema::hasTable('rivo_docker_cron_jobs')) {
            return;
        }

        $rows = DB::table('rivo_docker_cron_jobs')
            ->where('stack_id', (int) $this->record->id)
            ->orderByDesc('id')
            ->get();

        foreach ($rows as $r) {
            $this->jobs[] = [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'service_name' => (string) $r->service_name,
                'schedule' => (string) $r->schedule,
                'command' => (string) $r->command,
                'active' => ($r->active ?? 'y') === 'y',
                'last_status' => (string) ($r->last_status ?: 'never'),
            ];
        }
    }

    public function addJob(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->validate([
            'name' => ['required', 'string', 'max:128'],
            'service_name' => ['required', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'schedule' => ['required', 'string', 'max:64'],
            'command' => ['required', 'string', 'max:512'],
        ]);

        if (! Schema::hasTable('rivo_docker_cron_jobs')) {
            return;
        }

        $id = DB::table('rivo_docker_cron_jobs')->insertGetId([
            'stack_id' => (int) $this->record->id,
            'server_id' => (int) ($this->record->server_id ?: 1),
            'name' => trim($this->name),
            'service_name' => trim($this->service_name),
            'schedule' => trim($this->schedule),
            'command' => trim($this->command),
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_cron_jobs',
                action: 'i',
                primaryField: 'id',
                primaryId: $id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'stack_name' => (string) $this->record->stack_name,
                    'service_name' => trim($this->service_name),
                    'schedule' => trim($this->schedule),
                    'command' => trim($this->command),
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        $this->name = '';
        $this->command = '';
        $this->loadJobs();

        Notification::make()->title('Container-Cronjob angelegt')->success()->send();
    }

    public function deleteJob(int $id): void
    {
        if (! Schema::hasTable('rivo_docker_cron_jobs')) {
            return;
        }

        DB::table('rivo_docker_cron_jobs')
            ->where('id', $id)
            ->where('stack_id', (int) $this->record->id)
            ->delete();

        $this->loadJobs();
        Notification::make()->title('Container-Cronjob gelöscht')->warning()->send();
    }

    public function render()
    {
        return view('livewire.docker-stack-crons-manager');
    }
}
