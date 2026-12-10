<?php

namespace App\Livewire;

use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Migrator\Models\MigrationJob;
use RivoCP\Migrator\Services\BackupArchiveAnalyzer;

class ServerMigrationManager extends Component
{
    public int $serverId = 1;

    public string $sourceFormat = 'generic_archive';

    public string $sourcePath = '/var/backup/import';

    public bool $dryRun = true;

    public bool $importWeb = true;

    public bool $importDb = true;

    public bool $importMail = true;

    public bool $importDns = true;

    /** @var array<string, mixed>|null */
    public ?array $previewPlan = null;

    public function mount(int $serverId = 1): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $this->serverId = $serverId;
    }

    public function analyzeSource(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! BackupArchiveAnalyzer::isSafeSourcePath($this->sourcePath)) {
            Notification::make()
                ->title('Ungültiger Quellpfad')
                ->body('Bitte einen absoluten Linux-Pfad ohne Sonderzeichen oder ".." angeben (z. B. /var/backup/import.tar.gz).')
                ->danger()
                ->send();

            return;
        }
        $this->previewPlan = BackupArchiveAnalyzer::analyze($this->sourceFormat, $this->sourcePath);
    }

    public function startMigration(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! BackupArchiveAnalyzer::isSafeSourcePath($this->sourcePath)) {
            Notification::make()->title('Ungültiger Quellpfad')->danger()->send();

            return;
        }

        $plan = $this->previewPlan ?? BackupArchiveAnalyzer::analyze($this->sourceFormat, $this->sourcePath);
        $jobId = 0;

        if (Schema::hasTable('rivo_migration_jobs')) {
            $job = MigrationJob::query()->create([
                'server_id' => $this->serverId,
                'source_format' => $plan['format'],
                'source_path' => $this->sourcePath,
                'dry_run' => $this->dryRun,
                'import_web' => $this->importWeb,
                'import_db' => $this->importDb,
                'import_mail' => $this->importMail,
                'import_dns' => $this->importDns,
                'plan_json' => json_encode($plan),
                'status' => 'queued',
                'created_by' => auth()->user()?->username ?? 'admin',
            ]);
            $jobId = (int) $job->id;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_migration_jobs',
                action: 'i',
                primaryField: 'id',
                primaryId: max(1, $jobId),
                oldRecord: [],
                newRecord: [
                    'id' => $jobId,
                    'source_format' => $plan['format'],
                    'source_path' => $this->sourcePath,
                    'dry_run' => $this->dryRun ? 'y' : 'n',
                    'import_web' => $this->importWeb ? 'y' : 'n',
                    'import_db' => $this->importDb ? 'y' : 'n',
                    'import_mail' => $this->importMail ? 'y' : 'n',
                    'import_dns' => $this->importDns ? 'y' : 'n',
                ],
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title($this->dryRun ? 'Migrations-Dry-Run eingereiht' : 'Server-Migration gestartet')
            ->body("rivocpd verarbeitet {$this->sourcePath} ({$plan['format']}).")
            ->success()
            ->send();
    }

    public function render()
    {
        $jobs = Schema::hasTable('rivo_migration_jobs')
            ? MigrationJob::query()->where('server_id', $this->serverId)->latest('id')->limit(10)->get()
            : collect();

        return view('livewire.server-migration-manager', [
            'formats' => BackupArchiveAnalyzer::formats(),
            'jobs' => $jobs,
        ]);
    }
}
