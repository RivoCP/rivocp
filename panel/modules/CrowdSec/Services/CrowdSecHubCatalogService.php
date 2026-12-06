<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Fetches and caches the official CrowdSec Hub collection catalog
 * (180+ collections with descriptions) for searchable multi-select UIs.
 */
class CrowdSecHubCatalogService
{
    public const HUB_INDEX_URL = 'https://raw.githubusercontent.com/crowdsecurity/hub/master/.index.json';

    public const CACHE_KEY = 'rivocp.crowdsec.hub_collections.v1';

    /**
     * @return array<string, string>
     */
    public function options(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, 21600, function (): array {
            $remote = $this->fetchRemote();
            if (! empty($remote)) {
                return $remote;
            }

            return self::fallbackOptions();
        });
    }

    /**
     * @return array<string, string>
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
                $desc = trim((string) ($meta['description'] ?? ''));
                if (strlen($desc) > 90) {
                    $desc = substr($desc, 0, 87) . '...';
                }
                $label = $desc !== '' ? "{$name} — {$desc}" : $name;

                if (str_starts_with($name, 'crowdsecurity/')) {
                    $official[$name] = $label;
                } else {
                    $community[$name] = $label;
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
     * @return array<string, string>
     */
    public static function fallbackOptions(): array
    {
        return [
            'crowdsecurity/linux' => 'crowdsecurity/linux — Core Linux syslog & PAM protection',
            'crowdsecurity/sshd' => 'crowdsecurity/sshd — OpenSSH brute-force & scan protection',
            'crowdsecurity/nginx' => 'crowdsecurity/nginx — NGINX parser & generic HTTP scenarios',
            'crowdsecurity/apache2' => 'crowdsecurity/apache2 — Apache2 parser & generic HTTP scenarios',
            'crowdsecurity/postfix' => 'crowdsecurity/postfix — Postfix SMTP brute-force & spam protection',
            'crowdsecurity/dovecot' => 'crowdsecurity/dovecot — Dovecot IMAP/POP3 brute-force protection',
            'crowdsecurity/http-cve' => 'crowdsecurity/http-cve — Detection for known HTTP CVEs & exploits',
            'crowdsecurity/base-http-scenarios' => 'crowdsecurity/base-http-scenarios — Bad user-agents, probing & crawling',
            'crowdsecurity/whitelist-good-actors' => 'crowdsecurity/whitelist-good-actors — Whitelist search engines & CDNs',
            'crowdsecurity/mariadb' => 'crowdsecurity/mariadb — MariaDB authentication protection',
            'crowdsecurity/mysql' => 'crowdsecurity/mysql — MySQL authentication protection',
            'crowdsecurity/proftpd' => 'crowdsecurity/proftpd — ProFTPD brute-force protection',
            'crowdsecurity/pure-ftpd' => 'crowdsecurity/pure-ftpd — Pure-FTPd brute-force protection',
            'crowdsecurity/wordpress' => 'crowdsecurity/wordpress — WordPress login & xmlrpc brute-force protection',
            'crowdsecurity/nextcloud' => 'crowdsecurity/nextcloud — Nextcloud brute-force protection',
            'crowdsecurity/roundcube' => 'crowdsecurity/roundcube — Roundcube webmail brute-force protection',
            'crowdsecurity/iptables' => 'crowdsecurity/iptables — Portscan & firewall log protection',
        ];
    }
}
