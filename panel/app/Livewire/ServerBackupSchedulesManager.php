<?php

namespace App\Livewire;

use App\Models\BackupSchedule;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ServerBackupSchedulesManager extends Component
{
    public int $serverId = 1;

    public string $name = 'Tägliches Nacht-Backup';

    public string $frequency = 'daily';

    public int $runHour = 2;

    public int $retentionDays = 14;

    public bool $includeFiles = true;

    public bool $includeDatabases = true;

    public bool $includeMail = true;

    public string $restoreDomain = '';

    public string $restoreScope = 'files';

    public string $restoreArchivePath = '/var/backup/';

    public function createSchedule(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! Schema::hasTable('rivo_backup_schedules')) {
            return;
        }
        $sched = BackupSchedule::query()->create([
            'server_id' => $this->serverId,
            'name' => trim($this->name) ?: 'Backup-Zeitplan',
            'scope' => 'all',
            'frequency' => in_array($this->frequency, ['daily', 'weekly', 'monthly'], true) ? $this->frequency : 'daily',
            'run_hour' => max(0, min(23, $this->runHour)),
            'retention_days' => max(1, min(365, $this->retentionDays)),
            'include_files' => $this->includeFiles ? 'y' : 'n',
            'include_databases' => $this->includeDatabases ? 'y' : 'n',
            'include_mail' => $this->includeMail ? 'y' : 'n',
            'active' => 'y',
        ]);

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_backup_schedules',
                action: 'i',
                primaryField: 'id',
                primaryId: (int) $sched->id,
                oldRecord: [],
                newRecord: $sched->toArray(),
                serverId: $this->serverId,
            );
        }

        Notification::make()->title("Backup-Zeitplan „{$sched->name}“ gespeichert")->body('rivocpd richtet den Cronjob automatisch ein.')->success()->send();
    }

    public function deleteSchedule(int $id): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! Schema::hasTable('rivo_backup_schedules')) {
            return;
        }
        $sched = BackupSchedule::query()->find($id);
        if (! $sched) {
            return;
        }
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_backup_schedules',
                action: 'd',
                primaryField: 'id',
                primaryId: (int) $sched->id,
                oldRecord: $sched->toArray(),
                newRecord: [],
                serverId: $this->serverId,
            );
        }
        $sched->delete();
        Notification::make()->title('Backup-Zeitplan gelöscht')->info()->send();
    }

    public function triggerSelectiveRestore(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $path = trim($this->restoreArchivePath);
        if (! str_starts_with($path, '/var/backup/') || str_contains($path, '..')) {
            Notification::make()->title('Archivpfad muss unter /var/backup/ liegen')->danger()->send();

            return;
        }
        $scope = in_array($this->restoreScope, ['files', 'databases', 'mail', 'full'], true) ? $this->restoreScope : 'files';

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_backup_restore',
                action: 'i',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: [
                    'server_id' => $this->serverId,
                    'archive_path' => $path,
                    'restore_scope' => $scope,
                    'target_domain' => trim($this->restoreDomain),
                ],
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title("Selektiver Restore ({$scope}) eingereiht")
            ->body("rivocpd stellt {$scope} aus {$path} wieder her.")
            ->warning()
            ->send();
    }

    public function render()
    {
        $schedules = Schema::hasTable('rivo_backup_schedules')
            ? BackupSchedule::query()->where('server_id', $this->serverId)->latest('id')->get()
            : collect();

        return view('livewire.server-backup-schedules-manager', ['schedules' => $schedules]);
    }
}
