<?php

namespace App\Services;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Fail-safe Beszel Hub REST API client (PocketBase /api/collections/*).
 * Powers both the Dashboard summary widget and the native RivoCP Server Monitoring UI
 * (systems, historical time-series stats, systemd services, alerts, and node provisioning).
 */
class BeszelApiClient
{
    private const CACHE_KEY = 'rivocp:beszel:summary:v1';

    /**
     * Resolve internal loopback URL when Beszel runs locally on 127.0.0.1:8091,
     * falling back to the configured external base_url.
     */
    private function resolveApiBaseUrl(IntegratedService $svc): string
    {
        $baseUrl = rtrim((string) $svc->base_url, '/');
        $cfg = is_array($svc->config_json) ? $svc->config_json : [];
        $internal = rtrim((string) ($cfg['internal_url'] ?? ''), '/');
        if ($internal !== '') {
            return $internal;
        }

        // Fast local loopback check (Beszel Hub runs on 127.0.0.1:8091 on RivoCP hosts)
        $local = 'http://127.0.0.1:8091';
        $localHealthy = Cache::remember('rivocp:beszel:local_healthy', now()->addSeconds(60), function () use ($local): bool {
            try {
                return Http::connectTimeout(1)->timeout(1)->get($local . '/api/health')->successful();
            } catch (\Throwable) {
                return false;
            }
        });

        return $localHealthy ? $local : $baseUrl;
    }

    /**
     * Obtain a cached PocketBase auth token for the given RivoCP admin user.
     */
    public function authTokenForUser(IntegratedService $svc, RivoUser $user): ?string
    {
        $cacheKey = 'rivocp:beszel:token:u' . $user->userid;

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($svc, $user): ?string {
            try {
                $sess = app(BeszelUserSyncService::class)->issueSessionPayload($svc, $user);
                $token = (string) ($sess['token'] ?? '');

                return $token !== '' ? $token : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    private function authedHttp(IntegratedService $svc, RivoUser $user, int $timeout = 4): \Illuminate\Http\Client\PendingRequest
    {
        $req = Http::connectTimeout(2)->timeout($timeout)->withoutVerifying()->acceptJson();
        $token = $this->authTokenForUser($svc, $user);
        if ($token !== null) {
            $req = $req->withToken($token);
        } else {
            $secret = $svc->getDecryptedSecret();
            if ($secret !== '') {
                $req = $req->withToken($secret);
            }
        }

        return $req;
    }

    /**
     * @return array{
     *   available: bool,
     *   nodes_online: int,
     *   nodes_total: int,
     *   cpu_pct: float,
     *   mem_pct: float,
     *   disk_pct: float,
     *   net_mb_s: float,
     *   systems: array<int, array<string, mixed>>
     * }
     */
    public function fetchSummary(bool $fresh = false, ?RivoUser $user = null): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || empty($svc->base_url)) {
            return $this->unavailable();
        }

        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(15), function () use ($svc, $user): array {
            $baseUrl = $this->resolveApiBaseUrl($svc);
            $parts = parse_url($baseUrl);
            if (! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
                return $this->unavailable();
            }

            try {
                $authUser = $user ?? RivoUser::query()->where('typ', 'admin')->where('active', 1)->first();
                $req = $authUser instanceof RivoUser
                    ? $this->authedHttp($svc, $authUser, 3)
                    : Http::connectTimeout(1)->timeout(2)->withoutVerifying()->acceptJson();

                $response = $req->get($baseUrl . '/api/collections/systems/records', [
                    'perPage' => 50,
                    'sort' => 'name',
                ]);

                if (! $response->successful()) {
                    return $this->unavailable();
                }

                $items = $response->json('items');
                if (! is_array($items)) {
                    return $this->unavailable();
                }

                $total = count($items);
                $online = 0;
                $cpuSum = 0.0;
                $memSum = 0.0;
                $diskSum = 0.0;
                $netSum = 0.0;
                $systems = [];

                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $status = strtolower((string) ($item['status'] ?? ''));
                    $info = is_array($item['info'] ?? null) ? $item['info'] : [];
                    $cpu = (float) ($info['cpu'] ?? 0);
                    $mem = (float) ($info['mp'] ?? 0);
                    $disk = (float) ($info['dp'] ?? 0);
                    // Beszel 0.21+ reports info.bb in bytes/s; legacy reported info.b in MB/s
                    $netBytesPerSec = isset($info['bb']) ? (float) $info['bb'] : ((float) ($info['b'] ?? 0) * 1048576.0);
                    $netMbS = $netBytesPerSec / 1048576.0;
                    $loadArr = is_array($info['la'] ?? null) ? $info['la'] : [0, 0, 0];
                    $svArr = is_array($info['sv'] ?? null) ? $info['sv'] : [0, 0];

                    if ($status === 'up') {
                        $online++;
                        $cpuSum += $cpu;
                        $memSum += $mem;
                        $diskSum += $disk;
                        $netSum += $netMbS;
                    }

                    $systems[] = [
                        'id' => (string) ($item['id'] ?? ''),
                        'name' => (string) ($item['name'] ?? 'node'),
                        'host' => (string) ($item['host'] ?? ''),
                        'port' => (string) ($item['port'] ?? '45876'),
                        'status' => $status ?: 'unknown',
                        'cpu' => round($cpu, 1),
                        'mem' => round($mem, 1),
                        'disk' => round($disk, 1),
                        'net' => round($netMbS, 3),
                        'net_bps' => (int) round($netBytesPerSec),
                        'cores' => (int) ($info['t'] ?? 0),
                        'uptime_sec' => (int) ($info['u'] ?? 0),
                        'agent_version' => (string) ($info['v'] ?? ''),
                        'load' => [
                            round((float) ($loadArr[0] ?? 0), 2),
                            round((float) ($loadArr[1] ?? 0), 2),
                            round((float) ($loadArr[2] ?? 0), 2),
                        ],
                        'services_active' => (int) ($svArr[0] ?? 0),
                        'services_failed' => (int) ($svArr[1] ?? 0),
                        'updated' => (string) ($item['updated'] ?? ''),
                    ];
                }

                $divisor = max(1, $online);

                return [
                    'available' => true,
                    'nodes_online' => $online,
                    'nodes_total' => $total,
                    'cpu_pct' => round($cpuSum / $divisor, 1),
                    'mem_pct' => round($memSum / $divisor, 1),
                    'disk_pct' => round($diskSum / $divisor, 1),
                    'net_mb_s' => round($netSum, 2),
                    'systems' => $systems,
                ];
            } catch (\Throwable) {
                return $this->unavailable();
            }
        });
    }

    /**
     * Fetch historical time-series stats for a system from PocketBase system_stats.
     *
     * @return array{
     *   points: list<array{ts: string, label: string, cpu: float, mem: float, mem_used_gb: float, mem_total_gb: float, disk: float, disk_used_gb: float, disk_total_gb: float, net_rx_kbs: float, net_tx_kbs: float, disk_read_kbs: float, disk_write_kbs: float, load1: float}>,
     *   latest_cores: list<float>
     * }
     */
    public function fetchSystemStats(RivoUser $user, string $systemId, string $range = '1h'): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || $systemId === '') {
            return ['points' => [], 'latest_cores' => []];
        }

        [$pbType, $perPage, $timeFmt] = match ($range) {
            '12h' => ['10m', 72, 'H:i'],
            '24h' => ['20m', 72, 'H:i'],
            '7d' => ['120m', 84, 'd.m H:i'],
            '30d' => ['480m', 90, 'd.m'],
            default => ['1m', 60, 'H:i'],
        };

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $systemId);
        $baseUrl = $this->resolveApiBaseUrl($svc);

        try {
            $res = $this->authedHttp($svc, $user, 4)->get($baseUrl . '/api/collections/system_stats/records', [
                'filter' => "system=\"{$safeId}\" && type=\"{$pbType}\"",
                'sort' => '-created',
                'perPage' => $perPage,
            ]);

            if (! $res->successful()) {
                return ['points' => [], 'latest_cores' => []];
            }

            $items = array_reverse((array) $res->json('items', []));
            $points = [];
            $latestCores = [];

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $st = is_array($item['stats'] ?? null) ? $item['stats'] : [];
                $created = (string) ($item['created'] ?? '');
                $ts = strtotime($created) ?: time();
                $b = is_array($st['b'] ?? null) ? $st['b'] : [0, 0];
                $dio = is_array($st['dio'] ?? null) ? $st['dio'] : [0, 0];
                $la = is_array($st['la'] ?? null) ? $st['la'] : [0];

                $points[] = [
                    'ts' => $created,
                    'label' => date($timeFmt, $ts),
                    'cpu' => round((float) ($st['cpu'] ?? 0), 2),
                    'mem' => round((float) ($st['mp'] ?? 0), 2),
                    'mem_used_gb' => round((float) ($st['mu'] ?? 0), 2),
                    'mem_total_gb' => round((float) ($st['m'] ?? 0), 2),
                    'disk' => round((float) ($st['dp'] ?? 0), 2),
                    'disk_used_gb' => round((float) ($st['du'] ?? 0), 2),
                    'disk_total_gb' => round((float) ($st['d'] ?? 0), 2),
                    'net_rx_kbs' => round(((float) ($b[0] ?? 0)) / 1024.0, 2),
                    'net_tx_kbs' => round(((float) ($b[1] ?? 0)) / 1024.0, 2),
                    'disk_read_kbs' => round(((float) ($dio[0] ?? 0)) / 1024.0, 2),
                    'disk_write_kbs' => round(((float) ($dio[1] ?? 0)) / 1024.0, 2),
                    'load1' => round((float) ($la[0] ?? 0), 2),
                ];

                if (is_array($st['cpus'] ?? null)) {
                    $latestCores = array_values(array_map(fn ($v) => round((float) $v, 1), $st['cpus']));
                }
            }

            return [
                'points' => $points,
                'latest_cores' => $latestCores,
            ];
        } catch (\Throwable) {
            return ['points' => [], 'latest_cores' => []];
        }
    }

    /**
     * Fetch systemd services reported by beszel-agent for a system.
     *
     * @return list<array{id: string, name: string, state: string, sub: string, is_active: bool, is_failed: bool, cpu: float, cpu_peak: float, mem_mb: float, mem_peak_mb: float}>
     */
    public function fetchSystemdServices(RivoUser $user, string $systemId): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || $systemId === '') {
            return [];
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $systemId);
        $baseUrl = $this->resolveApiBaseUrl($svc);

        try {
            $res = $this->authedHttp($svc, $user, 4)->get($baseUrl . '/api/collections/systemd_services/records', [
                'filter' => "system=\"{$safeId}\"",
                'sort' => '-memory',
                'perPage' => 250,
            ]);

            if (! $res->successful()) {
                return [];
            }

            $stateMap = [0 => 'active', 1 => 'reloading', 2 => 'inactive', 3 => 'failed', 4 => 'activating', 5 => 'deactivating'];
            $subMap = [0 => 'running', 1 => 'dead', 2 => 'exited', 3 => 'failed', 4 => 'start', 5 => 'stop', 6 => 'waiting'];

            $out = [];
            foreach ((array) $res->json('items', []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $stateCode = (int) ($item['state'] ?? 0);
                $subCode = (int) ($item['sub'] ?? 0);
                $stateLabel = $stateMap[$stateCode] ?? 'unknown';
                $subLabel = $subMap[$subCode] ?? 'other';

                $out[] = [
                    'id' => (string) ($item['id'] ?? ''),
                    'name' => (string) ($item['name'] ?? ''),
                    'state' => $stateLabel,
                    'sub' => $subLabel,
                    'is_active' => $stateCode === 0,
                    'is_failed' => $stateCode === 3 || $subCode === 3,
                    'cpu' => round((float) ($item['cpu'] ?? 0), 2),
                    'cpu_peak' => round((float) ($item['cpuPeak'] ?? 0), 2),
                    'mem_mb' => round(((float) ($item['memory'] ?? 0)) / 1048576.0, 1),
                    'mem_peak_mb' => round(((float) ($item['memPeak'] ?? 0)) / 1048576.0, 1),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fetch configured alert rules from Beszel Hub.
     *
     * @return list<array{id: string, system: string, name: string, value: float, min: int, triggered: bool}>
     */
    public function fetchAlerts(RivoUser $user, ?string $systemId = null): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y') {
            return [];
        }

        $baseUrl = $this->resolveApiBaseUrl($svc);
        $params = ['perPage' => 100, 'sort' => 'name'];
        if ($systemId !== null && $systemId !== '') {
            $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $systemId);
            $params['filter'] = "system=\"{$safeId}\"";
        }

        try {
            $res = $this->authedHttp($svc, $user, 4)->get($baseUrl . '/api/collections/alerts/records', $params);
            if (! $res->successful()) {
                return [];
            }

            $out = [];
            foreach ((array) $res->json('items', []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $out[] = [
                    'id' => (string) ($item['id'] ?? ''),
                    'system' => (string) ($item['system'] ?? ''),
                    'name' => (string) ($item['name'] ?? ''),
                    'value' => (float) ($item['value'] ?? 0),
                    'min' => (int) ($item['min'] ?? 1),
                    'triggered' => (bool) ($item['triggered'] ?? false),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function createAlert(RivoUser $user, string $systemId, string $metric, float $value, int $min): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y') {
            return ['ok' => false, 'error' => 'Beszel ist nicht aktiviert.'];
        }

        $baseUrl = $this->resolveApiBaseUrl($svc);
        $sess = app(BeszelUserSyncService::class)->issueSessionPayload($svc, $user);
        $pbUserId = (string) ($sess['record']['id'] ?? '');

        try {
            $res = $this->authedHttp($svc, $user, 5)->post($baseUrl . '/api/collections/alerts/records', [
                'system' => $systemId,
                'user' => $pbUserId,
                'name' => $metric,
                'value' => $value,
                'min' => max(1, $min),
            ]);

            if (! $res->successful()) {
                return ['ok' => false, 'error' => (string) ($res->json('message') ?: 'HTTP ' . $res->status())];
            }

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function deleteAlert(RivoUser $user, string $alertId): bool
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || $alertId === '') {
            return false;
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $alertId);
        $baseUrl = $this->resolveApiBaseUrl($svc);

        try {
            return $this->authedHttp($svc, $user, 5)
                ->delete($baseUrl . '/api/collections/alerts/records/' . $safeId)
                ->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Fetch Hub SSH public key & version for 1-click beszel-agent installation.
     *
     * @return array{key: string, version: string}
     */
    public function fetchHubKey(RivoUser $user): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y') {
            return ['key' => '', 'version' => ''];
        }

        $baseUrl = $this->resolveApiBaseUrl($svc);

        return Cache::remember('rivocp:beszel:hub_key', now()->addMinutes(10), function () use ($svc, $user, $baseUrl): array {
            try {
                $res = $this->authedHttp($svc, $user, 4)->get($baseUrl . '/api/beszel/getkey');
                if (! $res->successful()) {
                    return ['key' => '', 'version' => ''];
                }

                return [
                    'key' => (string) ($res->json('key') ?? ''),
                    'version' => (string) ($res->json('v') ?? ''),
                ];
            } catch (\Throwable) {
                return ['key' => '', 'version' => ''];
            }
        });
    }

    /**
     * Register a new monitored server node in Beszel Hub.
     *
     * @return array{ok: bool, id: ?string, error: ?string}
     */
    public function createSystem(RivoUser $user, string $name, string $host, int $port = 45876): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y') {
            return ['ok' => false, 'id' => null, 'error' => 'Beszel ist nicht aktiviert.'];
        }

        $baseUrl = $this->resolveApiBaseUrl($svc);
        $sess = app(BeszelUserSyncService::class)->issueSessionPayload($svc, $user);
        $pbUserId = (string) ($sess['record']['id'] ?? '');

        try {
            $res = $this->authedHttp($svc, $user, 5)->post($baseUrl . '/api/collections/systems/records', [
                'name' => trim($name),
                'host' => trim($host),
                'port' => (string) max(1, min(65535, $port)),
                'users' => $pbUserId !== '' ? [$pbUserId] : [],
            ]);

            if (! $res->successful()) {
                return ['ok' => false, 'id' => null, 'error' => (string) ($res->json('message') ?: 'HTTP ' . $res->status())];
            }

            Cache::forget(self::CACHE_KEY);

            return ['ok' => true, 'id' => (string) ($res->json('id') ?? ''), 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'id' => null, 'error' => $e->getMessage()];
        }
    }

    public function deleteSystem(RivoUser $user, string $systemId): bool
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || $systemId === '') {
            return false;
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $systemId);
        $baseUrl = $this->resolveApiBaseUrl($svc);

        try {
            $ok = $this->authedHttp($svc, $user, 5)
                ->delete($baseUrl . '/api/collections/systems/records/' . $safeId)
                ->successful();
            if ($ok) {
                Cache::forget(self::CACHE_KEY);
            }

            return $ok;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{
     *   available: bool,
     *   nodes_online: int,
     *   nodes_total: int,
     *   cpu_pct: float,
     *   mem_pct: float,
     *   disk_pct: float,
     *   net_mb_s: float,
     *   systems: array<int, array<string, mixed>>
     * }
     */
    private function unavailable(): array
    {
        return [
            'available' => false,
            'nodes_online' => 0,
            'nodes_total' => 0,
            'cpu_pct' => 0.0,
            'mem_pct' => 0.0,
            'disk_pct' => 0.0,
            'net_mb_s' => 0.0,
            'systems' => [],
        ];
    }
}
