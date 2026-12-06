<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Fetches and caches the official CrowdSec Hub collection catalog
 * (180+ collections with version, author, and description).
 */
class CrowdSecHubCatalogService
{
    public const HUB_INDEX_URL = 'https://raw.githubusercontent.com/crowdsecurity/hub/master/.index.json';

    public const CACHE_KEY = 'rivocp.crowdsec.hub_catalog.v2';

    /**
     * Structured catalog keyed by collection name.
     *
     * @return array<string, array{name: string, version: string, author: string, description: string, official: bool}>
     */
    public function catalog(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, 21600, function (): array {
            $remote = $this->fetchRemote();
            if (! empty($remote)) {
                return $remote;
            }

            return self::fallbackCatalog();
        });
    }

    /**
     * Flat `name => label` options for simple selects.
     *
     * @return array<string, string>
     */
    public function options(bool $fresh = false): array
    {
        $out = [];
        foreach ($this->catalog($fresh) as $name => $meta) {
            $out[$name] = $meta['version'] !== '' ? "{$name} ({$meta['version']})" : $name;
        }

        return $out;
    }

    /**
     * @return array<string, array{name: string, version: string, author: string, description: string, official: bool}>
     */
    private function fetchRemote(): array
    {
        try {
            $resp = Http::timeout(6)
                ->acceptJson()
                ->get(self::HUB_INDEX_URL);

            if (! $resp->successful()) {
                return [];
            }

            $collections = $resp->json('collections');
            if (! is_array($collections) || empty($collections)) {
                return [];
            }

            $official = [];
            $community = [];

            foreach ($collections as $name => $meta) {
                if (! is_string($name) || ! is_array($meta)) {
                    continue;
                }
                $ver = trim((string) ($meta['version'] ?? ''));
                $author = trim((string) ($meta['author'] ?? (explode('/', $name)[0] ?? '')));
                $desc = trim((string) ($meta['description'] ?? ''));
                $isOfficial = str_starts_with($name, 'crowdsecurity/');

                $entry = [
                    'name' => $name,
                    'version' => $ver !== '' ? (str_starts_with($ver, 'v') ? $ver : 'v' . $ver) : '',
                    'author' => $author,
                    'description' => $desc,
                    'official' => $isOfficial,
                ];

                if ($isOfficial) {
                    $official[$name] = $entry;
                } else {
                    $community[$name] = $entry;
                }
            }

            ksort($official);
            ksort($community);

            return $official + $community;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, array{name: string, version: string, author: string, description: string, official: bool}>
     */
    public static function fallbackCatalog(): array
    {
        $items = [
            'crowdsecurity/linux' => ['v0.2', 'Core Linux syslog, geoip & PAM protection'],
            'crowdsecurity/sshd' => ['v0.5', 'OpenSSH parser and brute-force detection'],
            'crowdsecurity/nginx' => ['v0.5', 'NGINX parser and generic HTTP scenarios'],
            'crowdsecurity/apache2' => ['v0.4', 'Apache2 parser and generic HTTP scenarios'],
            'crowdsecurity/postfix' => ['v0.3', 'Postfix SMTP parser and spammer/brute-force detection'],
            'crowdsecurity/dovecot' => ['v0.3', 'Dovecot IMAP/POP3 parser and brute-force detection'],
            'crowdsecurity/http-cve' => ['v2.0', 'Detection for known HTTP CVEs and web exploits'],
            'crowdsecurity/base-http-scenarios' => ['v1.1', 'Bad user-agents, probing, crawling and sensitive files'],
            'crowdsecurity/whitelist-good-actors' => ['v0.2', 'Whitelist legitimate search engines and CDNs'],
            'crowdsecurity/mariadb' => ['v0.2', 'MariaDB authentication brute-force protection'],
            'crowdsecurity/mysql' => ['v0.2', 'MySQL authentication brute-force protection'],
            'crowdsecurity/proftpd' => ['v0.2', 'ProFTPD brute-force detection'],
            'crowdsecurity/pure-ftpd' => ['v0.2', 'Pure-FTPd brute-force detection'],
            'crowdsecurity/wordpress' => ['v0.3', 'WordPress login and xmlrpc brute-force protection'],
            'crowdsecurity/nextcloud' => ['v0.2', 'Nextcloud login brute-force protection'],
            'crowdsecurity/roundcube' => ['v0.2', 'Roundcube webmail brute-force protection'],
            'crowdsecurity/iptables' => ['v0.2', 'Portscan and firewall log protection'],
        ];

        $out = [];
        foreach ($items as $name => [$ver, $desc]) {
            $out[$name] = [
                'name' => $name,
                'version' => $ver,
                'author' => 'crowdsecurity',
                'description' => $desc,
                'official' => true,
            ];
        }

        return $out;
    }
}
