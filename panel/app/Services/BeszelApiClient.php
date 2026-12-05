<?php

namespace App\Services;

use App\Models\IntegratedService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Lightweight, fail-safe Beszel Hub REST API client (PocketBase /api/collections/systems/records).
 * Uses a 2s timeout + 20s cache so the Dashboard never stalls and falls back seamlessly
 * to native rivocpd monitor_data whenever Beszel is disabled or unreachable.
 */
class BeszelApiClient
{
    private const CACHE_KEY = 'rivocp:beszel:summary:v1';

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
    public function fetchSummary(bool $fresh = false): array
    {
        $svc = IntegratedService::forService('beszel');
        if (! $svc || $svc->enabled !== 'y' || empty($svc->base_url)) {
            return $this->unavailable();
        }

        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(20), function () use ($svc): array {
            $baseUrl = rtrim((string) $svc->base_url, '/');
            $parts = parse_url($baseUrl);
            if (! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
                return $this->unavailable();
            }

            try {
                $req = Http::connectTimeout(1)->timeout(2)->acceptJson();
                $secret = $svc->getDecryptedSecret();
                if ($secret !== '') {
                    $req = $req->withToken($secret);
                }

                $response = $req->get($baseUrl . '/api/collections/systems/records', [
                    'perPage' => 25,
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
                    $net = (float) ($info['b'] ?? 0);

                    if ($status === 'up') {
                        $online++;
                        $cpuSum += $cpu;
                        $memSum += $mem;
                        $diskSum += $disk;
                        $netSum += $net;
                    }

                    $systems[] = [
                        'name' => (string) ($item['name'] ?? 'node'),
                        'host' => (string) ($item['host'] ?? ''),
                        'status' => $status ?: 'unknown',
                        'cpu' => round($cpu, 1),
                        'mem' => round($mem, 1),
                        'disk' => round($disk, 1),
                        'net' => round($net, 2),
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
