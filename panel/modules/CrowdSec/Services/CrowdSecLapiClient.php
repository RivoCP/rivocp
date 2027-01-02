<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RivoCP\CrowdSec\Models\CrowdSecAllowlist;
use RivoCP\CrowdSec\Models\CrowdSecNode;

/**
 * CrowdSec LAPI v1 Client & Multi-Server Bouncer / Watcher / CTI Integration.
 * Supports Bouncer API keys (`/v1/decisions`), Watcher JWT (`/v1/watchers/login`, `/v1/alerts`),
 * optional CrowdSec CTI v2 IP reputation, and host runtime detection.
 */
class CrowdSecLapiClient
{
    public static function isDockerInstalled(): bool
    {
        return is_executable('/usr/bin/docker')
            || is_executable('/usr/local/bin/docker')
            || is_executable('/usr/bin/podman');
    }

    /**
     * Reads local CrowdSec LAPI watcher credentials if a panel-readable YAML file exists.
     *
     * @return array{url: string, login: string, password: string}|null
     */
    public function detectLocalWatcherCredentials(): ?array
    {
        foreach (['/etc/rivocpd/crowdsec-panel.yaml', '/etc/crowdsec/local_api_credentials.yaml'] as $path) {
            if (! is_readable($path)) {
                continue;
            }
            $raw = (string) @file_get_contents($path);
            if ($raw === '') {
                continue;
            }
            $url = preg_match('/^\s*url:\s*["\']?([^\s"\']+)/m', $raw, $m) ? trim($m[1]) : 'http://127.0.0.1:8085';
            $login = preg_match('/^\s*login:\s*["\']?([^\s"\']+)/m', $raw, $m) ? trim($m[1]) : '';
            $password = preg_match('/^\s*password:\s*["\']?([^\s"\']+)/m', $raw, $m) ? trim($m[1]) : '';

            if ($login !== '' && $password !== '') {
                return ['url' => rtrim($url, '/'), 'login' => $login, 'password' => $password];
            }
        }

        return null;
    }

    private function client(CrowdSecNode $node): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $node->lapi_url, '/'))
            ->withHeaders(['X-Api-Key' => $node->decryptedApiKey()])
            ->acceptJson()
            ->timeout(8);
    }

    /**
     * Authenticate as a CrowdSec LAPI Watcher and return a cached JWT.
     */
    public function getWatcherToken(string $lapiUrl, string $login, string $password): ?string
    {
        $lapiUrl = rtrim(trim($lapiUrl), '/');
        if ($lapiUrl === '' || $login === '' || $password === '') {
            return null;
        }

        $cacheKey = 'rivocp:crowdsec:jwt:' . hash('sha256', $lapiUrl . '|' . $login);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($lapiUrl, $login, $password): ?string {
            try {
                $resp = Http::baseUrl($lapiUrl)
                    ->acceptJson()
                    ->timeout(6)
                    ->post('/v1/watchers/login', [
                        'machine_id' => $login,
                        'password' => $password,
                    ]);

                if (! $resp->successful()) {
                    return null;
                }

                $token = (string) ($resp->json('token') ?? '');

                return $token !== '' ? $token : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Fetch live alerts from CrowdSec LAPI `/v1/alerts` using Watcher JWT.
     *
     * @param  array<string, string|int>  $query
     * @return array<int, array<string, mixed>>
     */
    public function fetchLiveAlerts(string $lapiUrl, string $login, string $password, array $query = []): array
    {
        $token = $this->getWatcherToken($lapiUrl, $login, $password);
        if ($token === null) {
            return [];
        }

        try {
            $resp = Http::baseUrl(rtrim($lapiUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(8)
                ->get('/v1/alerts', array_merge(['limit' => 100], $query));

            if (! $resp->successful()) {
                return [];
            }

            $json = $resp->json();

            return is_array($json) ? $json : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fetch a single full alert (including events & meta context) from CrowdSec LAPI `/v1/alerts/{id}`.
     *
     * @return array<string, mixed>|null
     */
    public function fetchAlertDetail(string $lapiUrl, string $login, string $password, int $alertId): ?array
    {
        $token = $this->getWatcherToken($lapiUrl, $login, $password);
        if ($token === null || $alertId <= 0) {
            return null;
        }

        try {
            $resp = Http::baseUrl(rtrim($lapiUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(8)
                ->get('/v1/alerts/' . $alertId);

            if (! $resp->successful()) {
                return null;
            }

            $json = $resp->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Push a manual decision directly to CrowdSec LAPI (`POST /v1/alerts`) via Watcher JWT.
     */
    public function pushManualDecision(
        string $lapiUrl,
        string $login,
        string $password,
        string $scope,
        string $value,
        string $type,
        string $duration,
        string $reason
    ): bool {
        $token = $this->getWatcherToken($lapiUrl, $login, $password);
        if ($token === null) {
            return false;
        }

        $nowIso = gmdate('Y-m-d\TH:i:s\Z');
        $payload = [[
            'scenario' => $reason !== '' ? $reason : 'manual/rivocp',
            'scenario_hash' => '',
            'scenario_version' => '',
            'message' => "Manual {$type} via RivoCP for {$value} ({$duration})",
            'events_count' => 1,
            'start_at' => $nowIso,
            'stop_at' => $nowIso,
            'capacity' => 0,
            'leakspeed' => '0s',
            'simulated' => false,
            'source' => [
                'scope' => $scope,
                'value' => $value,
                'ip' => filter_var($value, FILTER_VALIDATE_IP) ? $value : '',
            ],
            'decisions' => [[
                'origin' => 'rivocp',
                'type' => $type,
                'scope' => $scope,
                'value' => $value,
                'duration' => $duration,
                'scenario' => $reason !== '' ? $reason : 'manual/rivocp',
                'simulated' => false,
            ]],
        ]];

        try {
            $resp = Http::baseUrl(rtrim($lapiUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(8)
                ->post('/v1/alerts', $payload);

            return $resp->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Delete active LAPI decisions for an IP/value (`DELETE /v1/decisions?value=...`) via Watcher JWT.
     */
    public function deleteDecisionOnLapi(string $lapiUrl, string $login, string $password, string $value): bool
    {
        $token = $this->getWatcherToken($lapiUrl, $login, $password);
        if ($token === null || trim($value) === '') {
            return false;
        }

        try {
            $resp = Http::baseUrl(rtrim($lapiUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(8)
                ->delete('/v1/decisions', ['value' => trim($value)]);

            return $resp->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Fetch active decisions via Watcher `/v1/alerts?has_active_decision=true` or Bouncer `/v1/decisions`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchActiveDecisionsFromWatcher(string $lapiUrl, string $login, string $password, ?string $ip = null): array
    {
        $query = ['has_active_decision' => 'true', 'limit' => 200];
        if ($ip !== null && $ip !== '') {
            $query['ip'] = $ip;
        }

        $alerts = $this->fetchLiveAlerts($lapiUrl, $login, $password, $query);
        $decisions = [];
        foreach ($alerts as $alert) {
            if (! is_array($alert) || empty($alert['decisions']) || ! is_array($alert['decisions'])) {
                continue;
            }
            $source = is_array($alert['source'] ?? null) ? $alert['source'] : [];
            foreach ($alert['decisions'] as $dec) {
                if (! is_array($dec)) {
                    continue;
                }
                $dec['country'] = (string) ($source['cn'] ?? '');
                $dec['as_name'] = (string) ($source['as_name'] ?? '');
                $dec['alert_id'] = $alert['id'] ?? null;
                $dec['created_at'] = (string) ($alert['created_at'] ?? '');
                $decisions[] = $dec;
            }
        }

        return $decisions;
    }

    /**
     * Optional CrowdSec CTI v2 Smoke lookup for IP Inspector.
     *
     * @return array<string, mixed>|null
     */
    public function lookupCti(string $ip, string $ctiApiKey): ?array
    {
        $ctiApiKey = trim($ctiApiKey);
        if ($ctiApiKey === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        try {
            $resp = Http::withHeaders(['x-api-key' => $ctiApiKey])
                ->acceptJson()
                ->timeout(6)
                ->get('https://cti.api.crowdsec.net/v2/smoke/' . rawurlencode($ip));

            if (! $resp->successful()) {
                return null;
            }

            $json = $resp->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Verify connectivity & bouncer API key against CrowdSec LAPI `/v1/decisions`.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(CrowdSecNode $node): array
    {
        if ($node->decryptedApiKey() === '') {
            return ['ok' => false, 'message' => 'Missing CrowdSec Bouncer API key'];
        }

        $resp = $this->client($node)->get('/v1/decisions', ['ip' => '127.0.0.1']);
        $ok = $resp->successful();
        $msg = $ok
            ? 'CrowdSec LAPI reachable (HTTP ' . $resp->status() . ')'
            : 'CrowdSec LAPI error (HTTP ' . $resp->status() . ')';

        $node->last_checked_at = now()->format('Y-m-d H:i:s');
        $node->last_status = $msg;
        $node->save();

        return ['ok' => $ok, 'message' => $msg];
    }

    /**
     * Fetch active live decisions from CrowdSec LAPI `/v1/decisions`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchLiveDecisions(CrowdSecNode $node): array
    {
        try {
            $resp = $this->client($node)->get('/v1/decisions');
            if (! $resp->successful()) {
                return [];
            }

            $json = $resp->json();

            return is_array($json) ? $json : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Generate Debian/Ubuntu setup commands & allowlist YAML for a CrowdSec node.
     *
     * @return array{bouncer_package: string, install_commands: array<int, string>, allowlist_yaml: string}
     */
    public function setupGuide(CrowdSecNode $node): array
    {
        $bouncerPkg = match ($node->bouncer_type) {
            'ufw', 'iptables' => 'crowdsec-firewall-bouncer-iptables',
            'nginx' => 'crowdsec-nginx-bouncer',
            'cloudflare' => 'crowdsec-cloudflare-bouncer',
            default => 'crowdsec-firewall-bouncer-nftables',
        };

        $collections = implode(' ', array_map('escapeshellarg', $node->collectionList()));

        $cmds = [
            "apt-get update && apt-get install -y crowdsec {$bouncerPkg}",
            "cscli collections install {$collections}",
            'systemctl enable --now crowdsec',
        ];

        $allowIps = CrowdSecAllowlist::query()
            ->where('active', 'y')
            ->whereIn('server_id', [0, (int) $node->server_id])
            ->pluck('cidr')
            ->all();

        $yamlLines = [
            'name: rivocp/allowlist',
            'description: "RivoCP managed trusted IP/CIDR allowlist"',
            'whitelist:',
            '  reason: "RivoCP trusted infrastructure"',
            '  cidr:',
        ];
        foreach ($allowIps ?: ['127.0.0.1/32', '::1/128'] as $cidr) {
            $yamlLines[] = '    - "' . $cidr . '"';
        }

        return [
            'bouncer_package' => $bouncerPkg,
            'install_commands' => $cmds,
            'allowlist_yaml' => implode("\n", $yamlLines) . "\n",
        ];
    }
}
