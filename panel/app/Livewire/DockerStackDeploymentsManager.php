<?php

namespace App\Livewire;

use App\Models\DockerStack;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DockerStackDeploymentsManager extends Component
{
    public DockerStack $record;

    /** @var array<int, array<string, mixed>> */
    public array $deployments = [];

    public function mount(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->loadDeployments();
    }

    public function loadDeployments(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->deployments = [];
        if (! Schema::hasTable('rivo_docker_deployments')) {
            return;
        }

        $rows = DB::table('rivo_docker_deployments')
            ->where('stack_id', (int) $this->record->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        foreach ($rows as $row) {
            $this->deployments[] = [
                'id' => (int) $row->id,
                'trigger_type' => (string) $row->trigger_type,
                'triggered_by' => (string) $row->triggered_by,
                'commit_sha' => (string) $row->commit_sha,
                'status' => (string) $row->status,
                'has_snapshot' => trim((string) ($row->compose_snapshot ?? '')) !== '',
                'duration_ms' => (int) $row->duration_ms,
                'created_at' => (string) $row->created_at,
            ];
        }
    }

    public function triggerDeploy(string $mode = 'redeploy'): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        if (Schema::hasTable('rivo_docker_deployments')) {
            DB::table('rivo_docker_deployments')->insert([
                'stack_id' => (int) $this->record->id,
                'server_id' => (int) ($this->record->server_id ?: 1),
                'trigger_type' => $mode,
                'triggered_by' => (string) (auth()->user()?->username ?? 'admin'),
                'status' => 'queued',
                'compose_snapshot' => (string) $this->record->compose_yaml,
                'created_at' => now(),
            ]);
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_stacks',
                action: 'u',
                primaryField: 'id',
                primaryId: (int) $this->record->id,
                oldRecord: [],
                newRecord: array_merge($this->record->toArray(), ['action_trigger' => $mode]),
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        $this->loadDeployments();
        Notification::make()
            ->title($mode === 'pull_update' ? 'Image-Pull & Redeploy eingereiht' : 'Deployment eingereiht')
            ->success()
            ->send();
    }

    public function rollbackTo(int $deploymentId): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        if (! Schema::hasTable('rivo_docker_deployments')) {
            return;
        }

        $dep = DB::table('rivo_docker_deployments')
            ->where('id', $deploymentId)
            ->where('stack_id', (int) $this->record->id)
            ->first();

        if (! $dep || trim((string) ($dep->compose_snapshot ?? '')) === '') {
            Notification::make()->title('Kein Compose-Snapshot für Rollback vorhanden')->danger()->send();

            return;
        }

        $this->record->update([
            'compose_yaml' => (string) $dep->compose_snapshot,
            'desired_state' => 'running',
        ]);

        DB::table('rivo_docker_deployments')->insert([
            'stack_id' => (int) $this->record->id,
            'server_id' => (int) ($this->record->server_id ?: 1),
            'trigger_type' => "rollback:#{$deploymentId}",
            'triggered_by' => (string) (auth()->user()?->username ?? 'admin'),
            'status' => 'queued',
            'compose_snapshot' => (string) $dep->compose_snapshot,
            'created_at' => now(),
        ]);

        $this->loadDeployments();
        Notification::make()
            ->title("Rollback auf Deployment #{$deploymentId} gestartet")
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.docker-stack-deployments-manager');
    }
}
