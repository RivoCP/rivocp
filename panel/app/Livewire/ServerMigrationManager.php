<?php

namespace App\Livewire;

use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Migrator\Models\MigrationJob;
use RivoCP\Migrator\Services\AaPanelMailImporter;
use RivoCP\Migrator\Services\BackupArchiveAnalyzer;

class ServerMigrationManager extends Component
{
    public int $serverId = 1;

    public string $sourceFormat = 'auto_detect';

    public string $connectionMode = 'remote_ssh';

    public string $sourcePath = '/';

    public string $sourceHost = '';

    public int $sourcePort = 22;

    public string $sourceUser = 'root';

    public string $sourceAuthType = 'password';

    public string $sourceSecret = '';

    public string $sourceApiUrl = '';

    public bool $dryRun = true;

    public bool $importWeb = true;

    public bool $importDb = true;

    public bool $importMail = true;

    public bool $importDns = true;

    public bool $importSslDkim = true;

    /** @var array<string, mixed>|null */
    public ?array $previewPlan = null;

    public function mount(int $serverId = 1): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $this->serverId = $serverId;
    }

    public function selectAdapter(string $adapterKey): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        $adapters = BackupArchiveAnalyzer::adapters();
        if (! array_key_exists($adapterKey, $adapters)) {
            return;
        }

        $meta = $adapters[$adapterKey];
        $this->sourceFormat = $adapterKey;
        $this->connectionMode = $meta['default_mode'];
        $this->sourcePath = $meta['default_path'];
        $this->sourcePort = (int) $meta['default_port'];
        $this->sourceAuthType = $meta['default_mode'] === 'api' ? 'api_token' : 'password';
        $this->importWeb = (bool) $meta['capabilities']['web'];
        $this->importDb = (bool) $meta['capabilities']['db'];
        $this->importMail = (bool) $meta['capabilities']['mail'];
        $this->importDns = (bool) $meta['capabilities']['dns'];
        $this->importSslDkim = (bool) $meta['capabilities']['ssl_dkim'];
        $this->previewPlan = null;
    }

    public function updatedSourceFormat(string $value): void
    {
        $this->selectAdapter($value);
    }

    public function analyzeSource(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! $this->validateSourceInputs()) {
            return;
        }

        $plan = BackupArchiveAnalyzer::analyze($this->sourceFormat, $this->sourcePath, [
            'connection_mode' => $this->connectionMode,
            'source_host' => $this->sourceHost,
            'source_port' => $this->sourcePort,
            'source_user' => $this->sourceUser,
            'source_api_url' => $this->sourceApiUrl,
        ]);

        if ($this->connectionMode === 'local_path' && in_array($this->sourceFormat, ['aapanel_mail_backup', 'aapanel'], true)) {
            $inspected = AaPanelMailImporter::inspect($this->sourcePath);
            $plan['items']['maildirs'] = count($inspected['mailboxes']);
            $plan['notes'] = array_merge($plan['notes'], $inspected['notes']);
        }

        $this->previewPlan = $plan;
    }

    public function startMigration(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if (! $this->validateSourceInputs()) {
            return;
        }

        $plan = $this->previewPlan ?? BackupArchiveAnalyzer::analyze($this->sourceFormat, $this->sourcePath, [
            'connection_mode' => $this->connectionMode,
            'source_host' => $this->sourceHost,
            'source_port' => $this->sourcePort,
            'source_user' => $this->sourceUser,
            'source_api_url' => $this->sourceApiUrl,
        ]);

        $importSummary = null;
        if (
            ! $this->dryRun
            && $this->connectionMode === 'local_path'
            && in_array($plan['format'], ['aapanel_mail_backup', 'aapanel'], true)
            && $this->importMail
        ) {
            $res = AaPanelMailImporter::import($this->sourcePath, $this->serverId, false, $this->importSslDkim);
            $importSummary = sprintf(
                'Panel-Import: %d Domains (+%d aktualisiert), %d Postfächer (+%d aktualisiert), %d Aliase, %d DKIM-Keys. rivocpd stellt jetzt die Maildirs wieder her.',
                $res['domains_created'],
                $res['domains_updated'],
                $res['mailboxes_created'],
                $res['mailboxes_updated'],
                $res['aliases_created'] + $res['aliases_updated'],
                $res['dkim_imported']
            );
        }

        $jobId = 0;

        if (Schema::hasTable('rivo_migration_jobs')) {
            $job = new MigrationJob([
                'server_id' => $this->serverId,
                'source_format' => $plan['format'],
                'connection_mode' => $this->connectionMode,
                'source_path' => $this->sourcePath !== '' ? $this->sourcePath : '/',
                'source_host' => $this->sourceHost !== '' ? $this->sourceHost : null,
                'source_port' => max(1, min(65535, (int) $this->sourcePort)),
                'source_user' => $this->sourceUser !== '' ? $this->sourceUser : null,
                'source_auth_type' => $this->sourceAuthType,
                'source_api_url' => $this->sourceApiUrl !== '' ? $this->sourceApiUrl : null,
                'dry_run' => $this->dryRun,
                'import_web' => $this->importWeb,
                'import_db' => $this->importDb,
                'import_mail' => $this->importMail,
                'import_dns' => $this->importDns,
                'import_ssl_dkim' => $this->importSslDkim,
                'plan_json' => json_encode($plan),
                'status' => 'queued',
                'summary' => $importSummary,
                'progress_percent' => $importSummary !== null ? 50 : 0,
                'created_by' => auth()->user()?->username ?? 'admin',
            ]);
            if (Schema::hasColumn('rivo_migration_jobs', 'source_secret_encrypted')) {
                $job->setPlainSecret($this->sourceSecret);
            }
            $job->save();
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
                    'connection_mode' => $this->connectionMode,
                    'source_path' => $this->sourcePath !== '' ? $this->sourcePath : '/',
                    'source_host' => trim($this->sourceHost),
                    'source_port' => max(1, min(65535, (int) $this->sourcePort)),
                    'source_user' => trim($this->sourceUser) ?: 'root',
                    'source_auth_type' => $this->sourceAuthType,
                    'source_secret' => trim($this->sourceSecret),
                    'source_api_url' => trim($this->sourceApiUrl),
                    'dry_run' => $this->dryRun ? 'y' : 'n',
                    'import_web' => $this->importWeb ? 'y' : 'n',
                    'import_db' => $this->importDb ? 'y' : 'n',
                    'import_mail' => $this->importMail ? 'y' : 'n',
                    'import_dns' => $this->importDns ? 'y' : 'n',
                    'import_ssl_dkim' => $this->importSslDkim ? 'y' : 'n',
                ],
                serverId: $this->serverId,
            );
        }

        // Clear raw secret from Livewire state immediately after queueing
        $this->sourceSecret = '';

        Notification::make()
            ->title($this->dryRun ? '1-Klick Migrations-Dry-Run eingereiht' : '1-Klick Server-Migration gestartet')
            ->body("rivocpd verarbeitet {$plan['source']} ({$plan['format']}, Modus: {$this->connectionMode}).")
            ->success()
            ->send();
    }

    private function validateSourceInputs(): bool
    {
        if ($this->connectionMode === 'local_path') {
            if (! BackupArchiveAnalyzer::isSafeSourcePath($this->sourcePath)) {
                Notification::make()
                    ->title('Ungültiger Quellpfad')
                    ->body('Bitte einen absoluten Linux-Pfad ohne Sonderzeichen oder ".." angeben (z. B. /var/backup/import.tar.gz).')
                    ->danger()
                    ->send();

                return false;
            }
        } elseif ($this->connectionMode === 'remote_ssh') {
            if (! BackupArchiveAnalyzer::isSafeRemoteHost($this->sourceHost)) {
                Notification::make()
                    ->title('Ungültiger Remote-Host')
                    ->body('Bitte eine gültige IP-Adresse oder einen Hostnamen ohne Sonderzeichen angeben.')
                    ->danger()
                    ->send();

                return false;
            }
            if ($this->sourcePath !== '' && ! BackupArchiveAnalyzer::isSafeSourcePath($this->sourcePath)) {
                Notification::make()
                    ->title('Ungültiger Remote-Pfad')
                    ->body('Der Remote-Pfad muss absolut sein (z. B. / oder /www).')
                    ->danger()
                    ->send();

                return false;
            }
        } elseif ($this->connectionMode === 'api') {
            if (! BackupArchiveAnalyzer::isSafeApiUrl($this->sourceApiUrl)) {
                Notification::make()
                    ->title('Ungültige API-URL')
                    ->body('Bitte eine gültige http(s):// URL zum Quell-Panel angeben (z. B. https://mail.example.org).')
                    ->danger()
                    ->send();

                return false;
            }
        }

        return true;
    }

    public function render()
    {
        $jobs = Schema::hasTable('rivo_migration_jobs')
            ? MigrationJob::query()->where('server_id', $this->serverId)->latest('id')->limit(10)->get()
            : collect();

        $adapters = BackupArchiveAnalyzer::adapters();
        $activeAdapter = $adapters[$this->sourceFormat] ?? $adapters['auto_detect'];

        return view('livewire.server-migration-manager', [
            'adapters' => $adapters,
            'activeAdapter' => $activeAdapter,
            'formats' => BackupArchiveAnalyzer::formats(),
            'jobs' => $jobs,
        ]);
    }
}
