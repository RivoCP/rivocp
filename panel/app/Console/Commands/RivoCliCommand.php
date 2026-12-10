<?php

namespace App\Console\Commands;

use App\Models\MailDomain;
use App\Models\Server;
use App\Models\WebDomain;
use App\Services\DatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use RivoCP\AppInstaller\Services\AppCatalog;
use RivoCP\Migrator\Services\BackupArchiveAnalyzer;

/**
 * Scriptable RivoCP Admin CLI (`php artisan rivocp:cli <action>`) for bulk operations,
 * billing automation, health diagnostics, VHost rebuilds, and migration dry-runs.
 */
class RivoCliCommand extends Command
{
    protected $signature = 'rivocp:cli
        {action : doctor | domain:list | domain:create | mail:list | app:catalog | vhost:rebuild | migrate:analyze}
        {target? : Optional domain, archive path, or server ID}
        {--server=1 : Target server ID}
        {--profile=default : VHost profile (default|wordpress|laravel|nextcloud|spa|proxy)}
        {--format=generic_archive : Migration source format}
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
            'migrate:analyze' => $this->cmdMigrateAnalyze((string) $this->option('format'), $target, $asJson),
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

    private function cmdMigrateAnalyze(string $format, string $sourcePath, bool $asJson): int
    {
        if (! BackupArchiveAnalyzer::isSafeSourcePath($sourcePath)) {
            return $this->failWith('Invalid source path (must be an absolute path without shell metacharacters).', $asJson);
        }

        return $this->emit(BackupArchiveAnalyzer::analyze($format, $sourcePath), $asJson);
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
