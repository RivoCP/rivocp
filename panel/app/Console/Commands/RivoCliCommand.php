<?php

namespace App\Console\Commands;

use App\Models\MailDomain;
use App\Models\Server;
use App\Models\WebDomain;
use App\Services\DatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use RivoCP\AppInstaller\Services\AppCatalog;
use RivoCP\Migrator\Services\AaPanelMailImporter;
use RivoCP\Migrator\Services\BackupArchiveAnalyzer;

/**
 * Scriptable RivoCP Admin CLI (`php artisan rivocp:cli <action>`) for bulk operations,
 * billing automation, health diagnostics, VHost rebuilds, and migration dry-runs.
 */
class RivoCliCommand extends Command
{
    protected $signature = 'rivocp:cli
        {action : doctor | domain:list | domain:create | mail:list | app:catalog | vhost:rebuild | migrate:adapters | migrate:analyze | migrate:run | migrate:aapanel-mail}
        {target? : Optional domain, archive path, API URL, or SSH host}
        {--server=1 : Target server ID}
        {--profile=default : VHost profile (default|wordpress|laravel|nextcloud|spa|proxy)}
        {--format=auto_detect : Migration source adapter (auto_detect|ispconfig3|hestiacp|cyberpanel|froxlor|cloudpanel|virtualmin|keyhelp|aapanel|mailcow|stalwart|generic_archive)}
        {--mode=local_path : Connection mode (api|remote_ssh|local_path)}
        {--user=root : Remote SSH username}
        {--port=22 : Remote SSH port}
        {--secret= : API key/token or SSH password}
        {--live : Execute live migration (default is dry-run)}
        {--json : Output machine-readable JSON}';

    protected $description = 'RivoCP Admin CLI for automation, diagnostics, VHost rebuilds, and migrations';

    public function handle(): int
    {
        $action = strtolower(trim((string) $this->argument('action')));
        $target = trim((string) ($this->argument('target') ?? ''));
        $serverId = max(1, (int) $this->option('server'));
        $asJson = (bool) $this->option('json');

        return match ($action) {
            'doctor' => $this->cmdDoctor($asJson),
            'domain:list' => $this->cmdDomainList($asJson),
            'domain:create' => $this->cmdDomainCreate($target, $serverId, (string) $this->option('profile'), $asJson),
            'mail:list' => $this->cmdMailList($asJson),
            'app:catalog' => $this->cmdAppCatalog($asJson),
            'vhost:rebuild' => $this->cmdVhostRebuild($serverId, $asJson),
            'migrate:adapters' => $this->cmdMigrateAdapters($asJson),
            'migrate:analyze' => $this->cmdMigrateAnalyze((string) $this->option('format'), $target, $asJson),
            'migrate:run' => $this->cmdMigrateRun($serverId, (string) $this->option('format'), (string) $this->option('mode'), $target, $asJson),
            'migrate:aapanel-mail' => $this->cmdMigrateAaPanelMail($serverId, $target, $asJson),
            default => $this->failWith("Unknown action: {$action}", $asJson),
        };
    }

    private function cmdDoctor(bool $asJson): int
    {
        $dbStatus = 'ok';
        $servers = 0;
        $webDomains = 0;
        $mailDomains = 0;
        try {
            $servers = Schema::hasTable('server') ? Server::query()->count() : 0;
            $webDomains = Schema::hasTable('web_domain') ? WebDomain::query()->count() : 0;
            $mailDomains = Schema::hasTable('mail_domain') ? MailDomain::query()->count() : 0;
        } catch (\Throwable $e) {
            $dbStatus = 'unreachable';
        }

        $checks = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database' => $dbStatus,
            'servers_count' => $servers,
            'web_domains_count' => $webDomains,
            'mail_domains_count' => $mailDomains,
            'app_catalog_count' => count(AppCatalog::all()),
            'status' => $dbStatus === 'ok' ? 'ok' : 'degraded',
        ];

        return $this->emit($checks, $asJson);
    }

    private function cmdDomainList(bool $asJson): int
    {
        $rows = Schema::hasTable('web_domain')
            ? WebDomain::query()->select(['domain_id', 'server_id', 'domain', 'active'])->limit(200)->get()->toArray()
            : [];

        return $this->emit(['domains' => $rows, 'count' => count($rows)], $asJson);
    }

    private function cmdDomainCreate(string $domain, int $serverId, string $profile, bool $asJson): int
    {
        $domain = strtolower(trim($domain));
        if ($domain === '' || ! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
            return $this->failWith('Valid domain name required (e.g. example.org).', $asJson);
        }
        if (! array_key_exists($profile, AppCatalog::vhostProfiles())) {
            $profile = 'default';
        }
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'web_domain',
                action: 'i',
                primaryField: 'domain_id',
                primaryId: 0,
                oldRecord: [],
                newRecord: [
                    'server_id' => $serverId,
                    'domain' => $domain,
                    'vhost_profile' => $profile,
                    'active' => 'y',
                ],
                serverId: $serverId,
            );
        }

        return $this->emit(['queued' => true, 'domain' => $domain, 'server_id' => $serverId, 'vhost_profile' => $profile], $asJson);
    }

    private function cmdMailList(bool $asJson): int
    {
        $rows = Schema::hasTable('mail_domain')
            ? MailDomain::query()->select(['domain_id', 'server_id', 'domain', 'active'])->limit(200)->get()->toArray()
            : [];

        return $this->emit(['mail_domains' => $rows, 'count' => count($rows)], $asJson);
    }

    private function cmdAppCatalog(bool $asJson): int
    {
        return $this->emit(['apps' => AppCatalog::all(), 'vhost_profiles' => AppCatalog::vhostProfiles()], $asJson);
    }

    private function cmdVhostRebuild(int $serverId, bool $asJson): int
    {
        $domains = Schema::hasTable('web_domain')
            ? WebDomain::query()->where('server_id', $serverId)->where('active', 'y')->get()
            : collect();

        $queued = 0;
        if (Schema::hasTable('sys_datalog')) {
            $dl = app(DatalogService::class);
            foreach ($domains as $d) {
                $dl->record(
                    table: 'web_domain',
                    action: 'u',
                    primaryField: 'domain_id',
                    primaryId: (int) $d->domain_id,
                    oldRecord: $d->toArray(),
                    newRecord: $d->toArray(),
                    serverId: $serverId,
                );
                $queued++;
            }
        }

        return $this->emit(['server_id' => $serverId, 'queued_vhosts' => $queued], $asJson);
    }

    private function cmdMigrateAdapters(bool $asJson): int
    {
        return $this->emit(['adapters' => BackupArchiveAnalyzer::adapters()], $asJson);
    }

    private function cmdMigrateAnalyze(string $format, string $sourcePath, bool $asJson): int
    {
        if (! BackupArchiveAnalyzer::isSafeSourcePath($sourcePath)) {
            return $this->failWith('Invalid source path (must be an absolute path without shell metacharacters).', $asJson);
        }

        return $this->emit(BackupArchiveAnalyzer::analyze($format, $sourcePath), $asJson);
    }

    private function cmdMigrateRun(int $serverId, string $format, string $mode, string $target, bool $asJson): int
    {
        $adapters = BackupArchiveAnalyzer::adapters();
        if (! array_key_exists($format, $adapters)) {
            return $this->failWith("Unknown migration adapter: {$format}", $asJson);
        }
        if (! in_array($mode, ['api', 'remote_ssh', 'local_path'], true)) {
            return $this->failWith("Invalid connection mode: {$mode}", $asJson);
        }

        $sourcePath = $mode === 'local_path' ? $target : $adapters[$format]['default_path'];
        $sourceHost = $mode === 'remote_ssh' ? $target : '';
        $sourceApiUrl = $mode === 'api' ? $target : '';

        if ($mode === 'local_path' && ! BackupArchiveAnalyzer::isSafeSourcePath($sourcePath)) {
            return $this->failWith('Invalid local source path.', $asJson);
        }
        if ($mode === 'remote_ssh' && ! BackupArchiveAnalyzer::isSafeRemoteHost($sourceHost)) {
            return $this->failWith('Invalid remote SSH host.', $asJson);
        }
        if ($mode === 'api' && ! BackupArchiveAnalyzer::isSafeApiUrl($sourceApiUrl)) {
            return $this->failWith('Invalid API URL.', $asJson);
        }

        $dryRun = ! (bool) $this->option('live');
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_migration_jobs',
                action: 'i',
                primaryField: 'id',
                primaryId: 0,
                oldRecord: [],
                newRecord: [
                    'source_format' => $format,
                    'connection_mode' => $mode,
                    'source_path' => $sourcePath,
                    'source_host' => $sourceHost,
                    'source_port' => max(1, min(65535, (int) $this->option('port'))),
                    'source_user' => trim((string) $this->option('user')) ?: 'root',
                    'source_auth_type' => $mode === 'api' ? 'api_token' : 'password',
                    'source_secret' => (string) ($this->option('secret') ?? ''),
                    'source_api_url' => $sourceApiUrl,
                    'dry_run' => $dryRun ? 'y' : 'n',
                    'import_web' => $adapters[$format]['capabilities']['web'] ? 'y' : 'n',
                    'import_db' => $adapters[$format]['capabilities']['db'] ? 'y' : 'n',
                    'import_mail' => $adapters[$format]['capabilities']['mail'] ? 'y' : 'n',
                    'import_dns' => $adapters[$format]['capabilities']['dns'] ? 'y' : 'n',
                    'import_ssl_dkim' => $adapters[$format]['capabilities']['ssl_dkim'] ? 'y' : 'n',
                ],
                serverId: $serverId,
            );
        }

        return $this->emit([
            'queued' => true,
            'server_id' => $serverId,
            'adapter' => $format,
            'mode' => $mode,
            'target' => $target,
            'dry_run' => $dryRun,
        ], $asJson);
    }

    private function cmdMigrateAaPanelMail(int $serverId, string $sourcePath, bool $asJson): int
    {
        if ($sourcePath === '') {
            return $this->failWith('Path to aaPanel mail export archive (.tar.gz) or directory is required.', $asJson);
        }

        $dryRun = ! (bool) $this->option('live');
        $stats = AaPanelMailImporter::import($sourcePath, $serverId, $dryRun, true);

        if (! $dryRun && Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_migration_jobs',
                action: 'i',
                primaryField: 'id',
                primaryId: 0,
                oldRecord: [],
                newRecord: [
                    'source_format' => 'aapanel_mail_backup',
                    'connection_mode' => 'local_path',
                    'source_path' => $sourcePath,
                    'dry_run' => 'n',
                    'import_web' => 'n',
                    'import_db' => 'n',
                    'import_mail' => 'y',
                    'import_dns' => 'n',
                    'import_ssl_dkim' => 'y',
                ],
                serverId: $serverId,
            );
        }

        return $this->emit([
            'adapter' => 'aapanel_mail_backup',
            'source_path' => $sourcePath,
            'dry_run' => $dryRun,
            'domains_found' => count($stats['manifest']['domains']),
            'mailboxes_found' => count($stats['manifest']['mailboxes']),
            'aliases_found' => count($stats['manifest']['aliases']),
            'dkim_found' => count($stats['manifest']['dkim']),
            'domains_created' => $stats['domains_created'],
            'mailboxes_created' => $stats['mailboxes_created'],
            'aliases_created' => $stats['aliases_created'],
            'dkim_imported' => $stats['dkim_imported'],
            'maildir_restore_queued' => ! $dryRun,
        ], $asJson);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function emit(array $payload, bool $asJson): int
    {
        if ($asJson) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');
        } else {
            foreach ($payload as $k => $v) {
                $this->line(sprintf('%-22s %s', $k.':', is_scalar($v) ? (string) $v : json_encode($v)));
            }
        }

        return self::SUCCESS;
    }

    private function failWith(string $message, bool $asJson): int
    {
        if ($asJson) {
            $this->line(json_encode(['error' => $message], JSON_UNESCAPED_SLASHES) ?: '{}');
        } else {
            $this->error($message);
        }

        return self::FAILURE;
    }
}
