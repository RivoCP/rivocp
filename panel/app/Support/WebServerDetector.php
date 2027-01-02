<?php

namespace App\Support;

use App\Models\Server;

/**
 * Detects which server binaries & web/backup/DNS/Python/stats engines are actually installed
 * on the host so UI dropdowns and toggles only offer plausible, working options.
 */
final class WebServerDetector
{
    public static function hasAnyBinary(string ...$paths): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }
        foreach ($paths as $p) {
            if (is_executable($p)) {
                return true;
            }
        }

        return false;
    }

    public static function isNginxAvailable(): bool
    {
        return self::hasAnyBinary('/usr/sbin/nginx', '/usr/bin/nginx');
    }

    public static function isApacheAvailable(): bool
    {
        return self::hasAnyBinary('/usr/sbin/apache2', '/usr/sbin/httpd');
    }

    public static function isCaddyAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return false;
        }
        if (is_executable('/usr/bin/caddy') || is_executable('/usr/local/bin/caddy')) {
            return true;
        }
        try {
            $srv = Server::query()->where('web_server', 1)->first();
            if ($srv && str_contains(strtolower((string) $srv->config), 'server_type=caddy')) {
                return true;
            }
        } catch (\Throwable) {
            // ignore
        }

        return false;
    }

    public static function isTraefikAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return false;
        }

        return is_executable('/usr/bin/traefik') || is_executable('/usr/local/bin/traefik');
    }

    public static function isModSecurityAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return is_dir('/etc/modsecurity') || is_file('/usr/lib/apache2/modules/mod_security2.so');
    }

    /**
     * Checks whether the installed webserver actually supports HTTP/3 (QUIC):
     * - Caddy supports HTTP/3 natively
     * - NGINX supports HTTP/3 only if compiled with --with-http_v3_module
     */
    public static function isHttp3Supported(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }
        if (self::isCaddyAvailable()) {
            return true;
        }
        if (self::isNginxAvailable()) {
            $out = (string) \rivo_shell_exec('nginx -V 2>&1');

            return str_contains($out, 'http_v3_module');
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public static function routingModeOptions(?string $currentValue = null): array
    {
        $hasNginx = self::isNginxAvailable();
        $hasApache = self::isApacheAvailable();
        $hasCaddy = self::isCaddyAvailable();

        $options = [];
        if ($hasNginx && $hasApache) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (NGINX → Apache2 Proxy)', 'Standard (NGINX → Apache2 Proxy)');
        } elseif ($hasNginx) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (NGINX + PHP-FPM)', 'Standard (NGINX + PHP-FPM)');
        } elseif ($hasApache) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (Apache2 + PHP-FPM)', 'Standard (Apache2 + PHP-FPM)');
        }

        if ($hasCaddy || $currentValue === 'caddy') {
            $options['caddy'] = RivoLang::label('Caddy (Auto-HTTPS & HTTP/3 QUIC)', 'Caddy (Auto-HTTPS & HTTP/3 QUIC)');
        }

        $proxyEngine = $hasCaddy && ! $hasNginx ? 'Caddy' : ($hasNginx && $hasCaddy ? 'NGINX / Caddy' : 'NGINX');
        $options['app_proxy'] = RivoLang::label("Reverse Proxy ({$proxyEngine} → Lokaler Port)", "Reverse Proxy ({$proxyEngine} → Local Port)");

        if ($options === []) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (Webserver)', 'Standard (Webserver)');
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function proxyModeOptions(bool $includeTraefik = false, ?string $currentValue = null): array
    {
        $hasNginx = self::isNginxAvailable();
        $hasCaddy = self::isCaddyAvailable();

        $options = [];
        if ($hasNginx || $currentValue === 'nginx' || (! $hasNginx && ! $hasCaddy)) {
            $options['nginx'] = RivoLang::label('NGINX (HTTP/2+3 + WebSocket — Empfohlen)', 'NGINX (HTTP/2+3 + WebSocket — Recommended)');
        }
        if ($hasCaddy || $currentValue === 'caddy') {
            $options['caddy'] = RivoLang::label('Caddy (Auto-HTTPS & HTTP/3 QUIC)', 'Caddy (Auto-HTTPS & HTTP/3 QUIC)');
        }
        if ($includeTraefik && (self::isTraefikAvailable() || $currentValue === 'traefik')) {
            $options['traefik'] = RivoLang::label('Traefik v3 (Docker-Labels + ACME)', 'Traefik v3 (Docker Labels + ACME)');
        }
        $options['none'] = RivoLang::label('Kein Proxy (nur intern)', 'No Proxy (internal only)');

        return $options;
    }

    public static function defaultProxyMode(): string
    {
        return (self::isCaddyAvailable() && ! self::isNginxAvailable()) ? 'caddy' : 'nginx';
    }

    /**
     * Only offer backup drivers whose CLI binary is installed (plus native S3/SFTP).
     *
     * @return array<string, string>
     */
    public static function backupDriverOptions(?string $currentValue = null): array
    {
        $options = [];
        if (self::hasAnyBinary('/usr/bin/restic', '/usr/local/bin/restic') || $currentValue === 'restic') {
            $options['restic'] = 'Restic (Verschlüsselte deduplizierte Snapshots — S3/B2/SFTP/Local)';
        }
        if (self::hasAnyBinary('/usr/bin/rclone', '/usr/local/bin/rclone') || $currentValue === 'rclone') {
            $options['rclone'] = 'Rclone (50+ Cloud-Speicher: Hetzner Storage Box, B2, WebDAV, S3)';
        }
        if (self::hasAnyBinary('/usr/bin/borg', '/usr/local/bin/borg') || $currentValue === 'borg_remote') {
            $options['borg_remote'] = 'BorgBackup Remote SSH (BorgBase / rsync.net)';
        }
        $options['s3'] = 'S3-kompatibler Object Storage (R2 / MinIO / AWS)';
        $options['sftp'] = 'Remote SFTP Mirror';

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function directiveSnippetTypeOptions(?string $currentValue = null): array
    {
        $options = [];
        if (self::isApacheAvailable() || $currentValue === 'apache') {
            $options['apache'] = 'Apache2';
        }
        if (self::isNginxAvailable() || $currentValue === 'nginx') {
            $options['nginx'] = 'NGINX';
        }
        if (self::isCaddyAvailable() || $currentValue === 'caddy') {
            $options['caddy'] = 'Caddy';
        }
        $options['php'] = 'PHP';
        $options['proxy'] = 'Proxy';

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function webStatsOptions(?string $currentValue = null): array
    {
        $options = [];
        if (self::hasAnyBinary('/usr/bin/goaccess', '/usr/local/bin/goaccess') || $currentValue === 'goaccess') {
            $options['goaccess'] = 'GoAccess';
        }
        if (self::hasAnyBinary('/usr/lib/cgi-bin/awstats.pl', '/usr/bin/awstats', '/usr/share/awstats/tools/awstats_buildstaticpages.pl') || $currentValue === 'awstats') {
            $options['awstats'] = 'AWStats';
        }
        $options[''] = RivoLang::label('Keine', 'None');

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function dnsProviderDriverOptions(?string $currentValue = null): array
    {
        $options = [
            'cloudflare' => 'Cloudflare DNS (v4 API + ACME DNS-01)',
        ];
        if (self::hasAnyBinary('/usr/sbin/named', '/usr/bin/named') || $currentValue === 'bind9') {
            $options['bind9'] = RivoLang::label('BIND9 (Lokaler Multi-Server)', 'BIND9 (Local Multi-Server)');
        }
        if (self::hasAnyBinary('/usr/sbin/pdns_server', '/usr/bin/pdnsutil') || $currentValue === 'powerdns') {
            $options['powerdns'] = RivoLang::label('PowerDNS (Lokaler Multi-Server)', 'PowerDNS (Local Multi-Server)');
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function pythonVersionOptions(?string $currentValue = null): array
    {
        $options = [];
        foreach (['3.13', '3.12', '3.11', '3.10'] as $ver) {
            if (self::hasAnyBinary("/usr/bin/python{$ver}", "/usr/local/bin/python{$ver}") || $currentValue === $ver) {
                $options[$ver] = "Python {$ver}";
            }
        }
        if ($options === []) {
            $options['3.12'] = 'Python 3 (System-Standard)';
        }

        return $options;
    }
}
