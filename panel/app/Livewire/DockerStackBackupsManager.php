<?php

namespace App\Livewire;

use App\Models\DockerStack;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DockerStackBackupsManager extends Component
{
    public DockerStack $record;

    public string $storage_target = 'local';

    public string $s3_bucket = '';

    public string $s3_endpoint = '';

    public string $schedule = 'manual';

    public bool $include_volumes = true;

    /** @var array<int, array<string, mixed>> */
    public array $backups = [];

    public function mount(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->loadBackups();
    }

    public function loadBackups(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->backups = [];
        if (! Schema::hasTable('rivo_docker_backups')) {
            return;
        }

        $rows = DB::table('rivo_docker_backups')
            ->where('stack_id', (int) $this->record->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        foreach ($rows as $r) {
            $this->backups[] = [
                'id' => (int) $r->id,
                'storage_target' => (string) $r->storage_target,
                's3_bucket' => (string) $r->s3_bucket,
                'include_volumes' => (bool) $r->include_volumes,
                'archive_path' => (string) $r->archive_path,
                'size_mb' => round(((int) $r->size_bytes) / 1048576, 1),
                'status' => (string) $r->status,
                'created_at' => (string) $r->created_at,
            ];
        }
    }

    public function triggerBackup(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $this->validate([
            'storage_target' => ['required', 'in:local,s3,r2'],
            'schedule' => ['required', 'string', 'max:64'],
        ]);

        if (! Schema::hasTable('rivo_docker_backups')) {
            return;
        }

        $id = DB::table('rivo_docker_backups')->insertGetId([
            'stack_id' => (int) $this->record->id,
            'server_id' => (int) ($this->record->server_id ?: 1),
            'storage_target' => $this->storage_target,
            's3_bucket' => trim($this->s3_bucket),
            's3_endpoint' => trim($this->s3_endpoint),
            'schedule' => $this->schedule,
            'include_volumes' => $this->include_volumes ? 1 : 0,
            'archive_path' => '/var/backup/docker/' . $this->record->stack_name . '-' . date('Ymd-His') . '.tar.zst',
            'status' => 'queued',
            'created_at' => now(),
        ]);

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_backups',
                action: 'i',
                primaryField: 'id',
                primaryId: $id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'stack_name' => (string) $this->record->stack_name,
                    'storage_target' => $this->storage_target,
                    's3_bucket' => trim($this->s3_bucket),
                    's3_endpoint' => trim($this->s3_endpoint),
                    'include_volumes' => $this->include_volumes ? 1 : 0,
                ],
                serverId: (int) ($this->record->server_id ?: 1),
            );
        }

        $this->loadBackups();
        Notification::make()
            ->title("Stack-Backup #{$id} in Warteschlange eingereiht")
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.docker-stack-backups-manager');
    }
}
