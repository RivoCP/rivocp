<?php

namespace RivoCP\Migrator\Services;

class BackupArchiveAnalyzer
{
    /**
     * Complete catalog of 1-click migration source adapters.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     category: 'auto'|'panel'|'mail'|'archive',
     *     description: string,
     *     default_mode: 'remote_ssh'|'api'|'local_path',
     *     default_path: string,
     *     default_port: int,
     *     supports_api: bool,
     *     api_placeholder: string,
     *     capabilities: array{web: bool, db: bool, mail: bool, dns: bool, ssl_dkim: bool},
     *     detect_markers: list<string>
     * }>
     */
    public static function adapters(): array
    {
        return [
            'auto_detect' => [
                'key' => 'auto_detect',
                'label' => 'Auto-Erkennung (1-Klick Scan)',
                'category' => 'auto',
                'description' => 'Erkennt automatisch das installierte Panel oder den Mailserver per SSH oder lokalem Pfad.',
                'default_mode' => 'remote_ssh',
                'default_path' => '/',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => [],
            ],
            'ispconfig3' => [
                'key' => 'ispconfig3',
                'label' => 'ISPConfig 3',
                'category' => 'panel',
                'description' => 'Websites (/var/www/clients), Datenbanken, Postfächer (/var/vmail), DNS-Zonen, SSL & Cron.',
                'default_mode' => 'api',
                'default_path' => '/var/www/clients',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://panel.example.org:8080/remote/json.php (User:Pass)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/usr/local/ispconfig', '/etc/ispconfig'],
            ],
            'hestiacp' => [
                'key' => 'hestiacp',
                'label' => 'HestiaCP / VestaCP',
                'category' => 'panel',
                'description' => 'Benutzer-Webs (/home/*/web), Maildirs (/home/*/mail), MySQL/PGSQL, DNS & Backup-.tar.',
                'default_mode' => 'api',
                'default_path' => '/usr/local/hestia/data/users',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://hestia.example.org:8083/api/ (ACCESS_KEY:SECRET_KEY)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/usr/local/hestia', '/usr/local/vesta'],
            ],
            'cyberpanel' => [
                'key' => 'cyberpanel',
                'label' => 'CyberPanel',
                'category' => 'panel',
                'description' => 'Websites (/home/*/public_html), Datenbanken, Maildir (/home/vmail) & PowerDNS-Zonen.',
                'default_mode' => 'api',
                'default_path' => '/home',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://cyberpanel.example.org:8090/cloudAPI/ (Basic Token)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/usr/local/CyberCP'],
            ],
            'froxlor' => [
                'key' => 'froxlor',
                'label' => 'Froxlor',
                'category' => 'panel',
                'description' => 'Kunden-Webroots (/var/customers/webs), Postfächer (/var/customers/mail), DBs & DNS.',
                'default_mode' => 'api',
                'default_path' => '/var/customers',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://froxlor.example.org/api.php (API_KEY:API_SECRET)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/var/www/html/froxlor', '/var/customers/webs'],
            ],
            'cloudpanel' => [
                'key' => 'cloudpanel',
                'label' => 'CloudPanel',
                'category' => 'panel',
                'description' => 'NGINX-Sites (/home/*/htdocs), MySQL/MariaDB-Datenbanken, PHP-Versionen & SSL.',
                'default_mode' => 'remote_ssh',
                'default_path' => '/home/clp',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => false, 'dns' => false, 'ssl_dkim' => true],
                'detect_markers' => ['/home/clp', '/etc/nginx/sites-enabled'],
            ],
            'virtualmin' => [
                'key' => 'virtualmin',
                'label' => 'Virtualmin / Webmin',
                'category' => 'panel',
                'description' => 'Virtualmin-Server & Backup-Archive (.tar.gz), Webs, Postfix/Dovecot Maildir & BIND9.',
                'default_mode' => 'api',
                'default_path' => '/etc/webmin/virtual-server',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://virtualmin.example.org:10000/virtual-server/remote.cgi (User:Pass)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/etc/webmin/virtual-server'],
            ],
            'keyhelp' => [
                'key' => 'keyhelp',
                'label' => 'KeyHelp',
                'category' => 'panel',
                'description' => 'Benutzer-Webs (/home/users/*/www), Postfächer (/var/mail/vhosts), DBs & DNS.',
                'default_mode' => 'api',
                'default_path' => '/home/users',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://keyhelp.example.org/api/v2 (X-API-Key)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/home/keyhelp', '/etc/keyhelp'],
            ],
            'aapanel' => [
                'key' => 'aapanel',
                'label' => 'aaPanel / BT-Panel (Web & E-Mail)',
                'category' => 'panel',
                'description' => 'Websites (/www/wwwroot), NGINX/Apache VHosts, MySQL-DBs & aaPanel Mail Server (/www/vmail + mail_sys).',
                'default_mode' => 'api',
                'default_path' => '/www',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://aapanel.example.org:8888 (API Secret Key → MD5 request_token)',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => ['/www/server/panel', '/www/wwwroot', '/www/vmail'],
            ],
            'aapanel_mail_backup' => [
                'key' => 'aapanel_mail_backup',
                'label' => 'aaPanel Mail-Backup (.tar.gz / postfixadmin.db)',
                'category' => 'mail',
                'description' => 'Offline-Komplett-Restore für aaPanel Mail (Domains, Postfächer + Passwort-Hashes, Aliase, Maildirs & DKIM) nach Server-Neuinstallation.',
                'default_mode' => 'local_path',
                'default_path' => '/var/backup/aapanel-mail-export.tar.gz',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => false, 'db' => false, 'mail' => true, 'dns' => false, 'ssl_dkim' => true],
                'detect_markers' => ['/www/vmail/postfixadmin.db'],
            ],
            'mailcow' => [
                'key' => 'mailcow',
                'label' => 'Mailcow (Dockerized)',
                'category' => 'mail',
                'description' => 'Domains, Postfächer, Aliase, Maildirs (vmail-vol-1), Sieve & DKIM-Schlüssel per SSH oder REST API.',
                'default_mode' => 'api',
                'default_path' => '/opt/mailcow-dockerized',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://mail.example.org (X-API-Key)',
                'capabilities' => ['web' => false, 'db' => false, 'mail' => true, 'dns' => false, 'ssl_dkim' => true],
                'detect_markers' => ['/opt/mailcow-dockerized/mailcow.conf'],
            ],
            'stalwart' => [
                'key' => 'stalwart',
                'label' => 'Stalwart Mail Server',
                'category' => 'mail',
                'description' => 'Domains, Principals/Postfächer, Aliase, DKIM & JMAP/IMAP-Sync per HTTP Management API, stalwart-cli oder SSH.',
                'default_mode' => 'api',
                'default_path' => '/opt/stalwart-mail',
                'default_port' => 22,
                'supports_api' => true,
                'api_placeholder' => 'https://mail.example.org:8080',
                'capabilities' => ['web' => false, 'db' => false, 'mail' => true, 'dns' => false, 'ssl_dkim' => true],
                'detect_markers' => ['/opt/stalwart-mail', '/etc/stalwart-mail'],
            ],
            'rivocp_export' => [
                'key' => 'rivocp_export',
                'label' => 'RivoCP Multi-Server Export (.rivo.tar.zst)',
                'category' => 'archive',
                'description' => 'Natives RivoCP Export-Paket inkl. Websites, Datenbanken, Postfächern und DNS.',
                'default_mode' => 'local_path',
                'default_path' => '/var/backup/export.rivo.tar.zst',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => [],
            ],
            'generic_archive' => [
                'key' => 'generic_archive',
                'label' => 'Standard Hosting-Backup-Archiv (.tar.gz / .tar.zst / .zip)',
                'category' => 'archive',
                'description' => 'Generisches Backup-Archiv mit Web-Roots, SQL-Dumps, Maildirs und Zonendateien.',
                'default_mode' => 'local_path',
                'default_path' => '/var/backup/import.tar.gz',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => true],
                'detect_markers' => [],
            ],
            'directory_tree' => [
                'key' => 'directory_tree',
                'label' => 'Lokales Server-Verzeichnis (/var/www, /var/vmail, SQL-Dumps)',
                'category' => 'archive',
                'description' => 'Direkter Import aus einem lokalen Verzeichnisbaum auf dem Ziel-Node.',
                'default_mode' => 'local_path',
                'default_path' => '/var/backup/import',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => true, 'db' => true, 'mail' => true, 'dns' => true, 'ssl_dkim' => false],
                'detect_markers' => [],
            ],
            'bind_zones' => [
                'key' => 'bind_zones',
                'label' => 'BIND9 DNS-Zonendateien (/etc/bind/zones/*.zone)',
                'category' => 'archive',
                'description' => 'Importiert klassische BIND9-Zonendateien direkt in RivoCP DNS.',
                'default_mode' => 'local_path',
                'default_path' => '/etc/bind/zones',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => false, 'db' => false, 'mail' => false, 'dns' => true, 'ssl_dkim' => false],
                'detect_markers' => [],
            ],
            'maildir_bundle' => [
                'key' => 'maildir_bundle',
                'label' => 'Maildir + Postfach-CSV-Import',
                'category' => 'archive',
                'description' => 'Importiert Postfächer aus einer CSV-Liste plus zugehörigen Maildir-Ordnern.',
                'default_mode' => 'local_path',
                'default_path' => '/var/backup/maildirs',
                'default_port' => 22,
                'supports_api' => false,
                'api_placeholder' => '',
                'capabilities' => ['web' => false, 'db' => false, 'mail' => true, 'dns' => false, 'ssl_dkim' => false],
                'detect_markers' => [],
            ],
        ];
    }

    /**
     * Supported source archive / directory / panel formats (key => label map).
     *
     * @return array<string, string>
     */
    public static function formats(): array
    {
        $out = [];
        foreach (self::adapters() as $key => $meta) {
            $out[$key] = $meta['label'];
        }

        return $out;
    }

    /**
     * Validate a migration source path (must be an absolute local path without shell metacharacters or traversal).
     */
    public static function isSafeSourcePath(string $path): bool
    {
        $trimmed = trim($path);
        if ($trimmed === '' || strlen($trimmed) > 512) {
            return false;
        }
        if (str_contains($trimmed, '..') || preg_match('/[;&|`$<>\r\n\0]/', $trimmed)) {
            return false;
        }

        return str_starts_with($trimmed, '/');
    }

    /**
     * Validate a remote SSH host (FQDN or IPv4/IPv6 without shell metacharacters or cloud metadata IP).
     */
    public static function isSafeRemoteHost(string $host): bool
    {
        $trimmed = strtolower(trim($host));
        if ($trimmed === '' || strlen($trimmed) > 253) {
            return false;
        }
        if (preg_match('/[\s;&|`$<>\r\n\0\/\\\\]/', $trimmed)) {
            return false;
        }
        if ($trimmed === '169.254.169.254' || $trimmed === 'metadata.google.internal') {
            return false;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/', $trimmed);
    }

    /**
     * Validate a remote API URL (Mailcow / Stalwart) with SSRF guard against metadata endpoints.
     */
    public static function isSafeApiUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > 255) {
            return false;
        }
        if (preg_match('/[\s;&|`$<>\r\n\0]/', $trimmed)) {
            return false;
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed)) {
            return false;
        }
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        return self::isSafeRemoteHost($host);
    }

    /**
     * Build a structured migration plan from a local directory, archive, remote SSH host, or API endpoint.
     *
     * @param  array{connection_mode?: string, source_host?: string|null, source_port?: int, source_user?: string|null, source_api_url?: string|null}  $options
     * @return array{format: string, connection_mode: string, source: string, exists: bool, items: array{web_roots: int, sql_dumps: int, maildirs: int, dns_zones: int}, notes: list<string>}
     */
    public static function analyze(string $format, string $sourcePath, array $options = []): array
    {
        $adapters = self::adapters();
        $resolvedFormat = array_key_exists($format, $adapters) ? $format : 'generic_archive';
        $meta = $adapters[$resolvedFormat];
        $mode = (string) ($options['connection_mode'] ?? 'local_path');
        if (! in_array($mode, ['remote_ssh', 'api', 'local_path'], true)) {
            $mode = $meta['default_mode'];
        }

        $items = ['web_roots' => 0, 'sql_dumps' => 0, 'maildirs' => 0, 'dns_zones' => 0];
        $notes = [];
        $exists = false;

        if ($mode === 'remote_ssh') {
            $host = trim((string) ($options['source_host'] ?? ''));
            $port = (int) ($options['source_port'] ?? 22);
            $user = trim((string) ($options['source_user'] ?? 'root')) ?: 'root';
            $notes[] = "1-Klick Remote-SSH Migration vorbereitet: {$user}@{$host}:{$port} (Adapter: {$meta['label']}).";
            $notes[] = 'rivocpd verbindet sich beim Start per SSH/rsync, erkennt alle Domains, Datenbanken, Postfächer & DKIM-Keys automatisch und führt den Transfer atomar aus.';
        } elseif ($mode === 'api') {
            $apiUrl = trim((string) ($options['source_api_url'] ?? ''));
            $notes[] = "1-Klick API-Migration vorbereitet: {$apiUrl} (Adapter: {$meta['label']}).";
            $notes[] = 'rivocpd liest Domains, Postfächer, Aliase & DKIM-Schlüssel direkt über die Management-API und synchronisiert Postfächer via IMAP/JMAP.';
        } else {
            $exists = is_file($sourcePath) || is_dir($sourcePath);
            if (! $exists) {
                $notes[] = 'Pfad existiert lokal auf diesem Panel-Node nicht (wird bei Ausführung direkt auf dem Ziel-Node durch rivocpd geprüft).';
            } elseif (is_dir($sourcePath)) {
                $items['sql_dumps'] = count(glob(rtrim($sourcePath, '/').'/*.sql*') ?: []);
                $items['dns_zones'] = count(glob(rtrim($sourcePath, '/').'/*.zone') ?: []);
                $items['web_roots'] = is_dir(rtrim($sourcePath, '/').'/web') ? 1 : count(glob(rtrim($sourcePath, '/').'/*/web') ?: []);
                $items['maildirs'] = is_dir(rtrim($sourcePath, '/').'/Maildir') ? 1 : count(glob(rtrim($sourcePath, '/').'/*/Maildir') ?: []);
                $notes[] = 'Verzeichnis-Analyse erfolgreich abgeschlossen.';
            } else {
                $notes[] = 'Archiv-Datei erkannt — detailliertes Entpacken & Dry-Run-Mapping erfolgt atomar im Go-Agent (rivocpd).';
            }
        }

        return [
            'format' => $resolvedFormat,
            'connection_mode' => $mode,
            'source' => $mode === 'api'
                ? (string) ($options['source_api_url'] ?? $sourcePath)
                : ($mode === 'remote_ssh' ? ((string) ($options['source_host'] ?? '')).':'.$sourcePath : $sourcePath),
            'exists' => $exists,
            'items' => $items,
            'notes' => $notes,
        ];
    }
}
