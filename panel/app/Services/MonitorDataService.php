<?php

namespace App\Services;

use App\Support\DnsModeResolver;
use Illuminate\Support\Facades\DB;

class MonitorDataService
{
    /**
     * Fetch and safely unserialize the latest monitor_data payload for a given type.
     *
     * @return array{state: string, created: int, data: array<mixed>}
     */
    public function latest(string $type, ?int $serverId = null): array
    {
        $query = DB::table('monitor_data')
            ->where('type', $type)
            ->orderByDesc('created');

        if ($serverId !== null) {
            $query->where('server_id', $serverId);
        }

        $row = $query->first();

        if (! $row) {
            return ['state' => 'unknown', 'created' => 0, 'data' => []];
        }

        $decoded = @unserialize((string) $row->data, ['allowed_classes' => false]);

        return [
            'state' => (string) ($row->state ?? 'unknown'),
            'created' => (int) ($row->created ?? 0),
            'data' => is_array($decoded) ? $decoded : [],
        ];
    }

    /**
     * Memory summary in GB parsed from /proc/meminfo monitor_data.
     *
     * @return array{total_gb: float, used_gb: float, cached_gb: float, available_gb: float, used_pct: float}
     */
    public function memorySummary(?int $serverId = null): array
    {
        $raw = $this->latest('mem_usage', $serverId)['data'];

        $total = (float) ($raw['MemTotal'] ?? 0);
        $available = (float) ($raw['MemAvailable'] ?? ($raw['MemFree'] ?? 0));
        $cached = (float) ($raw['Cached'] ?? 0) + (float) ($raw['Buffers'] ?? 0);

        if ($total <= 0) {
            return ['total_gb' => 0.0, 'used_gb' => 0.0, 'cached_gb' => 0.0, 'available_gb' => 0.0, 'used_pct' => 0.0];
        }

        $used = max(0.0, $total - $available);
        $gb = 1024 * 1024 * 1024;

        return [
            'total_gb' => round($total / $gb, 2),
            'used_gb' => round($used / $gb, 2),
            'cached_gb' => round($cached / $gb, 2),
            'available_gb' => round($available / $gb, 2),
            'used_pct' => round(($used / $total) * 100, 1),
        ];
    }

    /**
     * Filtered disk mount usage entries (excluding tiny tmpfs/shm mounts unless nothing else exists).
     *
     * @return array<int, array{mount: string, fs: string, size: string, used: string, available: string, percent: int}>
     */
    public function diskSummary(?int $serverId = null): array
    {
        $raw = $this->latest('disk_usage', $serverId)['data'];
        $disks = [];

        foreach ($raw as $entry) {
            if (! is_array($entry) || empty($entry['mounted'])) {
                continue;
            }
            $pct = (int) rtrim((string) ($entry['percent'] ?? '0'), '%');
            $disks[] = [
                'mount' => (string) $entry['mounted'],
                'fs' => (string) ($entry['fs'] ?? ''),
                'size' => (string) ($entry['size'] ?? ''),
                'used' => (string) ($entry['used'] ?? ''),
                'available' => (string) ($entry['available'] ?? ''),
                'percent' => max(0, min(100, $pct)),
            ];
        }

        return $disks;
    }

    /**
     * Service status map from monitor_data.services.
     *
     * @return array<string, bool>
     */
    public function servicesStatus(?int $serverId = null): array
    {
        $raw = $this->latest('services', $serverId)['data'];
        $map = [
            'Webserver' => (bool) ($raw['webserver'] ?? $raw['web_server'] ?? false),
            'SMTP (Postfix)' => (bool) ($raw['smtp_server'] ?? $raw['smtpserver'] ?? false),
            'IMAP (Dovecot)' => (bool) ($raw['imap_server'] ?? $raw['imapserver'] ?? false),
            'POP3 (Dovecot)' => (bool) ($raw['pop3_server'] ?? $raw['pop3server'] ?? false),
            'Database (MariaDB)' => (bool) ($raw['mysql_server'] ?? $raw['mysqlserver'] ?? false),
            'FTP Server' => (bool) ($raw['ftp_server'] ?? $raw['ftpserver'] ?? false),
        ];

        // Hide local BIND9 tile when external Cloudflare DNS mode is active
        if (! DnsModeResolver::isCloudflareActive()) {
            $map['DNS (BIND9)'] = (bool) ($raw['bind_server'] ?? $raw['bindserver'] ?? false);
        }

        return $map;
    }
}
