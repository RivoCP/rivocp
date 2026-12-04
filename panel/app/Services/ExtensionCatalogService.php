<?php

namespace App\Services;

use App\Contracts\RivoModule;
use App\Models\InstalledExtension;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * RivoCP Modular Extension Store & App Catalog.
 *
 * Allows administrators to discover, install, enable, disable, and uninstall
 * modular RivoCP extensions and server add-ons per cluster node with live
 * persistence in `rivo_installed_extensions`.
 */
class ExtensionCatalogService
{
    /**
     * Built-in catalog metadata for installable modules & server add-ons.
     *
     * @return array<string, array<string, mixed>>
     */
    public function catalogDefinitions(): array
    {
        return [
            'phpmyadmin' => [
                'id' => 'phpmyadmin',
                'name' => 'phpMyAdmin',
                'category' => 'Database',
                'version' => '5.2.x',
                'type' => 'module',
                'official' => true,
                'summary' => 'Full multi-server phpMyAdmin integration with hardened config.inc.php, HMAC-SHA256 single-use SSO from Websites/Databases, IP allowlisting & secret rotation.',
                'install_command' => 'apt-get update && apt-get install -y phpmyadmin php-mbstring php-zip php-gd php-json php-curl',
                'uninstall_command' => 'apt-get remove --purge -y phpmyadmin && rm -f /usr/share/phpmyadmin/rivocp-signon.php',
                'capabilities' => ['db_server', 'web_server'],
                'default_enabled' => true,
            ],
            'filemanager' => [
                'id' => 'filemanager',
                'name' => 'File Manager (FileGator v8)',
                'category' => 'Files & Storage',
                'version' => '8.x',
                'type' => 'module',
                'official' => true,
                'summary' => 'Multi-user web file manager powered by FileGator v8 with per-website chroot isolation, HMAC-SHA256 single-use SSO, archive tools & upload hardening.',
                'install_command' => 'git clone --branch v8 https://github.com/filegator/filegator.git /var/www/rivocp-filemanager && composer --working-dir=/var/www/rivocp-filemanager install --no-dev --optimize-autoloader',
                'uninstall_command' => 'rm -rf /var/www/rivocp-filemanager',
                'capabilities' => ['web_server', 'file_server'],
                'default_enabled' => true,
            ],
            'crowdsec' => [
                'id' => 'crowdsec',
                'name' => 'CrowdSec Security',
                'category' => 'Security',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'Collaborative IPS/WAF & multi-server LAPI security with NFTables, UFW, NGINX & Cloudflare bouncers.',
                'install_command' => 'curl -fsSL https://install.crowdsec.net | sh && apt-get install -y crowdsec crowdsec-firewall-bouncer-nftables',
                'uninstall_command' => 'apt-get remove --purge -y crowdsec crowdsec-firewall-bouncer-nftables',
                'capabilities' => ['firewall_server', 'web_server', 'mail_server'],
                'default_enabled' => true,
            ],
            'web' => [
                'id' => 'web',
                'name' => 'Web Stack & HTTP/3 Proxy',
                'category' => 'Web',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'Apache2, NGINX, NGINX->Apache2 Reverse Proxy, App Proxy, HTTP/3 QUIC, ModSecurity OWASP CRS & multi-PHP-FPM.',
                'install_command' => 'apt-get update && apt-get install -y nginx apache2 libapache2-mod-security2',
                'uninstall_command' => 'echo "Core web module disabled via RivoCP Extension Store."',
                'capabilities' => ['web_server'],
                'default_enabled' => true,
            ],
            'database' => [
                'id' => 'database',
                'name' => 'Multi-Engine Databases',
                'category' => 'Database',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'MariaDB/MySQL, PostgreSQL (pgvector/PostGIS), Valkey/Redis & MongoDB multi-node provisioning.',
                'install_command' => 'apt-get update && apt-get install -y mariadb-server postgresql redis-server',
                'uninstall_command' => 'echo "Database module disabled via RivoCP Extension Store."',
                'capabilities' => ['db_server'],
                'default_enabled' => true,
            ],
            'mail' => [
                'id' => 'mail',
                'name' => 'Modern Mail & DKIM',
                'category' => 'Mail',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'Postfix, Dovecot + Sieve + FTS Flatcurve, Rspamd, Auto-DKIM, ARC, MTA-STS, TLS-RPT & DANE.',
                'install_command' => 'apt-get update && apt-get install -y postfix dovecot-imapd dovecot-sieve rspamd',
                'uninstall_command' => 'echo "Mail module disabled via RivoCP Extension Store."',
                'capabilities' => ['mail_server'],
                'default_enabled' => true,
            ],
            'dns' => [
                'id' => 'dns',
                'name' => 'DNS & Cloudflare Sync',
                'category' => 'DNS',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'BIND9, PowerDNS & optional Cloudflare API v4 zone sync with DNSSEC, SVCB/HTTPS, TLSA & OPENPGPKEY.',
                'install_command' => 'apt-get update && apt-get install -y bind9 dnsutils',
                'uninstall_command' => 'echo "DNS module disabled via RivoCP Extension Store."',
                'capabilities' => ['dns_server'],
                'default_enabled' => true,
            ],
            'certificates' => [
                'id' => 'certificates',
                'name' => 'Multi-ACME Certificates',
                'category' => 'Security',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'Let\'s Encrypt, ZeroSSL, Buypass & Google CA automation via acme.sh (HTTP-01 & Cloudflare DNS-01).',
                'install_command' => 'curl -fsSL https://get.acme.sh | sh',
                'uninstall_command' => '~/.acme.sh/acme.sh --uninstall',
                'capabilities' => ['web_server', 'mail_server', 'file_server'],
                'default_enabled' => true,
            ],
            'ftp' => [
                'id' => 'ftp',
                'name' => 'Modern File Transfer (FTPS/SFTP)',
                'category' => 'Files & Storage',
                'version' => '1.0.0',
                'type' => 'module',
                'official' => true,
                'summary' => 'Pure-FTPd FTPS (TLS=2) & OpenSSH internal-sftp Chroot with key-only authentication.',
                'install_command' => 'apt-get update && apt-get install -y pure-ftpd-mysql openssh-server',
                'uninstall_command' => 'echo "FTP module disabled via RivoCP Extension Store."',
                'capabilities' => ['file_server', 'web_server'],
                'default_enabled' => true,
            ],
            'addon-borgbackup' => [
                'id' => 'addon-borgbackup',
                'name' => 'BorgBackup Offsite Engine',
                'category' => 'Backup & Ops',
                'version' => '1.4.x',
                'type' => 'addon',
                'official' => true,
                'summary' => 'Deduplicated, encrypted offsite backups with GFS retention and InnoDB --single-transaction snapshots.',
                'install_command' => 'apt-get update && apt-get install -y borgbackup',
                'uninstall_command' => 'apt-get remove -y borgbackup',
                'capabilities' => ['web_server', 'db_server', 'mail_server'],
                'default_enabled' => false,
            ],
            'addon-valkey' => [
                'id' => 'addon-valkey',
                'name' => 'Valkey / Redis In-Memory Cache',
                'category' => 'Database',
                'version' => '8.x',
                'type' => 'addon',
                'official' => true,
                'summary' => 'High-performance in-memory object cache & session store with ACL namespace isolation.',
                'install_command' => 'apt-get update && apt-get install -y redis-server php-redis',
                'uninstall_command' => 'apt-get remove -y redis-server',
                'capabilities' => ['db_server', 'web_server'],
                'default_enabled' => false,
            ],
            'addon-docker-runtime' => [
                'id' => 'addon-docker-runtime',
                'name' => 'Docker Engine & Compose V2',
                'category' => 'Containers',
                'version' => '27.x',
                'type' => 'addon',
                'official' => true,
                'summary' => 'Container runtime for isolated Node.js, Go, Python & microservice apps behind RivoCP App Proxy.',
                'install_command' => 'curl -fsSL https://get.docker.com | sh',
                'uninstall_command' => 'apt-get remove -y docker-ce docker-ce-cli containerd.io',
                'capabilities' => ['web_server'],
                'default_enabled' => false,
            ],
        ];
    }

    /**
     * Fetches and validates the remote HTTPS registry.json feed (RivoCP/registry)
     * with caching and safe fallback when offline.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fetchRemoteRegistry(bool $forceRefresh = false): array
    {
        $url = (string) config('rivocp.registry_url', '');
        if ($url === '' || ! str_starts_with($url, 'https://')) {
            return [];
        }

        $cacheKey = 'rivocp.extension_registry.' . md5($url);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $ttl = max(60, (int) config('rivocp.registry_cache_ttl', 900));

        return Cache::remember($cacheKey, $ttl, function () use ($url): array {
            try {
                $response = Http::timeout(5)->acceptJson()->get($url);
                if (! $response->successful()) {
                    return [];
                }
                $json = $response->json();
                if (! is_array($json) || ! is_array($json['extensions'] ?? null)) {
                    return [];
                }

                $parsed = [];
                foreach ($json['extensions'] as $entry) {
                    if (! is_array($entry) || empty($entry['id']) || ! is_string($entry['id'])) {
                        continue;
                    }
                    $id = $entry['id'];
                    if (! preg_match('/^[a-z0-9][a-z0-9-]{1,62}$/', $id)) {
                        continue;
                    }
                    $repo = (string) ($entry['repository'] ?? '');
                    if ($repo !== '' && ! str_starts_with($repo, 'https://')) {
                        continue;
                    }
                    $downloadUrl = isset($entry['download_url']) ? (string) $entry['download_url'] : null;
                    $sha256 = isset($entry['sha256']) ? (string) $entry['sha256'] : null;
                    if ($downloadUrl !== null && (! str_starts_with($downloadUrl, 'https://') || ! preg_match('/^[a-f0-9]{64}$/', (string) $sha256))) {
                        continue;
                    }

                    $parsed[$id] = [
                        'id' => $id,
                        'name' => (string) ($entry['name'] ?? $id),
                        'category' => (string) ($entry['category'] ?? 'Community'),
                        'version' => (string) ($entry['version'] ?? '1.0.0'),
                        'type' => in_array($entry['type'] ?? '', ['module', 'theme', 'addon'], true) ? $entry['type'] : 'addon',
                        'official' => (bool) ($entry['official'] ?? false),
                        'author' => (string) ($entry['author'] ?? 'Community'),
                        'license' => (string) ($entry['license'] ?? 'Unknown'),
                        'repository' => $repo,
                        'download_url' => $downloadUrl,
                        'sha256' => $sha256,
                        'summary' => (string) ($entry['summary'] ?? ''),
                        'capabilities' => is_array($entry['capabilities'] ?? null) ? $entry['capabilities'] : [],
                        'theme_colors' => is_array($entry['theme_colors'] ?? null) ? $entry['theme_colors'] : null,
                        'install_command' => (string) ($entry['install_command'] ?? ''),
                        'uninstall_command' => (string) ($entry['uninstall_command'] ?? ''),
                        'default_enabled' => (bool) ($entry['default_enabled'] ?? false),
                        'source' => 'registry',
                    ];
                }

                return $parsed;
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Merged built-in + remote registry definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public function mergedDefinitions(bool $forceRefresh = false): array
    {
        $defs = [];
        foreach ($this->catalogDefinitions() as $id => $def) {
            $defs[$id] = array_merge($def, ['source' => 'builtin']);
        }

        foreach ($this->fetchRemoteRegistry($forceRefresh) as $id => $remote) {
            $defs[$id] = isset($defs[$id])
                ? array_merge($defs[$id], $remote)
                : $remote;
        }

        return $defs;
    }

    /**
     * Returns full store listing merged with live DB state, remote registry & registered RivoModules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAll(int $serverId = 1, bool $forceRefresh = false): array
    {
        $registry = app(ModuleRegistry::class);
        $dbStates = $this->loadStates($serverId);
        $envDisabled = config('rivocp.disabled_modules', []);

        $items = [];
        foreach ($this->mergedDefinitions($forceRefresh) as $id => $def) {
            /** @var RivoModule|null $module */
            $module = $registry->get($id);
            $record = $dbStates[$id] ?? null;

            $status = $record?->status;
            if ($status === null) {
                if (in_array($id, $envDisabled, true)) {
                    $status = 'disabled';
                } else {
                    $status = ($def['default_enabled'] ?? false) ? 'installed' : 'available';
                }
            }

            $nodes = $registry->serversForCapabilities($def['capabilities'] ?? []);

            $items[] = [
                'id' => $id,
                'name' => $module?->name() ?? $def['name'],
                'category' => $def['category'],
                'version' => $record?->version ?? $module?->version() ?? $def['version'],
                'type' => $def['type'],
                'official' => (bool) ($def['official'] ?? true),
                'source' => $def['source'] ?? 'builtin',
                'repository' => $def['repository'] ?? null,
                'theme_colors' => $def['theme_colors'] ?? null,
                'summary' => $module?->description() ?? $def['summary'],
                'status' => $status,
                'enabled' => $status === 'installed' && ! in_array($id, $envDisabled, true),
                'capabilities' => $def['capabilities'] ?? [],
                'api_base' => $module ? '/api/v1/' . $module->apiPrefix() : null,
                'nodes' => $nodes->pluck('server_name')->all(),
                'install_command' => $def['install_command'] ?? '',
                'uninstall_command' => $def['uninstall_command'] ?? '',
                'installed_at' => $record?->installed_at?->toIso8601String(),
            ];
        }

        return $items;
    }

    public function setStatus(string $extensionId, string $status, int $serverId = 1, ?int $userId = null): InstalledExtension
    {
        $defs = $this->mergedDefinitions();
        if (! isset($defs[$extensionId])) {
            throw new InvalidArgumentException("Unknown RivoCP extension: {$extensionId}");
        }
        if (! in_array($status, ['installed', 'disabled', 'uninstalled'], true)) {
            throw new InvalidArgumentException("Invalid extension status: {$status}");
        }

        return InstalledExtension::query()->updateOrCreate(
            [
                'extension_id' => $extensionId,
                'server_id' => $serverId,
            ],
            [
                'status' => $status,
                'version' => (string) $defs[$extensionId]['version'],
                'installed_by' => $userId,
                'installed_at' => $status === 'installed' ? now() : null,
            ]
        );
    }

    /**
     * @return array<int, string>
     */
    public function disabledModuleIds(int $serverId = 1): array
    {
        if (! $this->hasTable()) {
            return [];
        }

        return InstalledExtension::query()
            ->where('server_id', $serverId)
            ->whereIn('status', ['disabled', 'uninstalled'])
            ->pluck('extension_id')
            ->all();
    }

    /**
     * @return array<string, InstalledExtension>
     */
    private function loadStates(int $serverId): array
    {
        if (! $this->hasTable()) {
            return [];
        }

        return InstalledExtension::query()
            ->where('server_id', $serverId)
            ->get()
            ->keyBy('extension_id')
            ->all();
    }

    private function hasTable(): bool
    {
        try {
            return Schema::hasTable('rivo_installed_extensions');
        } catch (\Throwable) {
            return false;
        }
    }
}
