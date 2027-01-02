<?php

namespace App\Services;

use App\Support\DnsModeResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitorDataService
{
    /**
     * Fetch and safely unserialize the latest monitor_data payload for a given type.
     *
     * @return array{state: string, created: int, data: array<mixed>}
     */
    public function latest(string $type, ?int $serverId = null): array
    {
        if (! Schema::hasTable('monitor_data')) {
            return ['state' => 'unknown', 'created' => 0, 'data' => []];
        }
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
     * Memory summary in GB parsed from /proc/meminfo (live) or monitor_data fallback.
     *
     * @return array{total_gb: float, used_gb: float, cached_gb: float, available_gb: float, used_pct: float, swap_total_gb: float, swap_used_gb: float}
     */
    public function memorySummary(?int $serverId = null): array
    {
        $live = $this->readProcMeminfo();
        if ($live['total_gb'] > 0) {
            return $live;
        }

        $raw = $this->latest('mem_usage', $serverId)['data'];

        $total = (float) ($raw['MemTotal'] ?? 0);
        $available = (float) ($raw['MemAvailable'] ?? ($raw['MemFree'] ?? 0));
        $cached = (float) ($raw['Cached'] ?? 0) + (float) ($raw['Buffers'] ?? 0);

        if ($total <= 0) {
            return [
                'total_gb' => 0.0,
                'used_gb' => 0.0,
                'cached_gb' => 0.0,
                'available_gb' => 0.0,
                'used_pct' => 0.0,
                'swap_total_gb' => 0.0,
                'swap_used_gb' => 0.0,
            ];
        }

        $used = max(0.0, $total - $available);
        $gb = 1024 * 1024 * 1024;

        return [
            'total_gb' => round($total / $gb, 2),
            'used_gb' => round($used / $gb, 2),
            'cached_gb' => round($cached / $gb, 2),
            'available_gb' => round($available / $gb, 2),
            'used_pct' => round(($used / $total) * 100, 1),
            'swap_total_gb' => 0.0,
            'swap_used_gb' => 0.0,
        ];
    }

    /**
     * Filtered disk mount usage entries with direct root filesystem fallback so charts are never empty.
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
                'percent' => clamp($pct, 0, 100),
            ];
        }

        if ($disks !== []) {
            return $disks;
        }

        return $this->readLiveDiskMounts();
    }

    /**
     * Live host telemetry (CPU, RAM, Network RX/TX, Storage, Load, Uptime) + rolling 20-sample sparkline history.
     *
     * @return array{
     *   cpu: array{percent: float, cores: int, load_1: float, load_5: float, load_15: float, history: list<float>},
     *   memory: array{total_gb: float, used_gb: float, cached_gb: float, available_gb: float, used_pct: float, swap_total_gb: float, swap_used_gb: float, history: list<float>},
     *   network: array{interface: string, rx_kbps: float, tx_kbps: float, rx_total_gb: float, tx_total_gb: float, rx_history: list<float>, tx_history: list<float>},
     *   disk: array{mount: string, total_gb: float, used_gb: float, free_gb: float, used_pct: float},
     *   uptime: string,
     *   hostname: string,
     *   updated_at: string
     * }
     */
    public function liveTelemetry(): array
    {
        $now = microtime(true);
        $cpu = $this->sampleCpu($now);
        $mem = $this->memorySummary();
        $net = $this->sampleNetwork($now);
        $disk = $this->sampleRootDisk();

        // Maintain a compact 20-point rolling history in cache (updated at most once every 3s)
        $history = Cache::get('rivocp:telemetry:history', [
            'ts' => 0.0,
            'cpu' => [],
            'ram' => [],
            'rx' => [],
            'tx' => [],
        ]);

        if (($now - (float) ($history['ts'] ?? 0.0)) >= 3.0 || empty($history['cpu'])) {
            $history['ts'] = $now;
            $history['cpu'] = array_slice(array_merge((array) ($history['cpu'] ?? []), [$cpu['percent']]), -20);
            $history['ram'] = array_slice(array_merge((array) ($history['ram'] ?? []), [$mem['used_pct']]), -20);
            $history['rx'] = array_slice(array_merge((array) ($history['rx'] ?? []), [$net['rx_kbps']]), -20);
            $history['tx'] = array_slice(array_merge((array) ($history['tx'] ?? []), [$net['tx_kbps']]), -20);
            Cache::put('rivocp:telemetry:history', $history, now()->addMinutes(30));
        }

        return [
            'cpu' => array_merge($cpu, ['history' => array_values($history['cpu'])]),
            'memory' => array_merge($mem, ['history' => array_values($history['ram'])]),
            'network' => array_merge($net, [
                'rx_history' => array_values($history['rx']),
                'tx_history' => array_values($history['tx']),
            ]),
            'disk' => $disk,
            'uptime' => $this->readUptime(),
            'hostname' => (string) (gethostname() ?: 'localhost'),
            'updated_at' => now()->format('H:i:s'),
        ];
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
            \App\Support\RivoLang::label('Datenbank (MariaDB)', 'Database (MariaDB)') => (bool) ($raw['mysql_server'] ?? $raw['mysqlserver'] ?? false),
            \App\Support\RivoLang::label('FTP-Server', 'FTP Server') => (bool) ($raw['ftp_server'] ?? $raw['ftpserver'] ?? false),
        ];

        // Hide local BIND9 tile when external Cloudflare DNS mode is active
        if (! DnsModeResolver::isCloudflareActive()) {
            $map['DNS (BIND9)'] = (bool) ($raw['bind_server'] ?? $raw['bindserver'] ?? false);
        }

        return $map;
    }

    /**
     * @return array{total_gb: float, used_gb: float, cached_gb: float, available_gb: float, used_pct: float, swap_total_gb: float, swap_used_gb: float}
     */
    private function readProcMeminfo(): array
    {
        $empty = [
            'total_gb' => 0.0,
            'used_gb' => 0.0,
            'cached_gb' => 0.0,
            'available_gb' => 0.0,
            'used_pct' => 0.0,
            'swap_total_gb' => 0.0,
            'swap_used_gb' => 0.0,
        ];

        if (! is_readable('/proc/meminfo')) {
            return $empty;
        }

        $content = @file_get_contents('/proc/meminfo');
        if (! is_string($content) || $content === '') {
            return $empty;
        }

        $values = [];
        foreach (explode("\n", $content) as $line) {
            if (preg_match('/^([A-Za-z0-9_()]+):\s+(\d+)\s+kB/', $line, $m)) {
                $values[$m[1]] = (float) $m[2] * 1024; // bytes
            }
        }

        $total = $values['MemTotal'] ?? 0.0;
        if ($total <= 0) {
            return $empty;
        }

        $available = $values['MemAvailable'] ?? ($values['MemFree'] ?? 0.0);
        $cached = ($values['Cached'] ?? 0.0) + ($values['Buffers'] ?? 0.0);
        $used = max(0.0, $total - $available);
        $swapTotal = $values['SwapTotal'] ?? 0.0;
        $swapFree = $values['SwapFree'] ?? 0.0;
        $gb = 1024 * 1024 * 1024;

        return [
            'total_gb' => round($total / $gb, 2),
            'used_gb' => round($used / $gb, 2),
            'cached_gb' => round($cached / $gb, 2),
            'available_gb' => round($available / $gb, 2),
            'used_pct' => round(($used / $total) * 100, 1),
            'swap_total_gb' => round($swapTotal / $gb, 2),
            'swap_used_gb' => round(max(0.0, $swapTotal - $swapFree) / $gb, 2),
        ];
    }

    /**
     * @return array{percent: float, cores: int, load_1: float, load_5: float, load_15: float}
     */
    private function sampleCpu(float $now): array
    {
        $cores = 1;
        if (is_readable('/proc/cpuinfo')) {
            $cpuinfo = @file_get_contents('/proc/cpuinfo');
            if (is_string($cpuinfo)) {
                $matches = preg_match_all('/^processor\s*:/m', $cpuinfo);
                if ($matches > 0) {
                    $cores = $matches;
                }
            }
        }

        $load = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: [0.0, 0.0, 0.0]) : [0.0, 0.0, 0.0];
        $load1 = round((float) ($load[0] ?? 0.0), 2);
        $load5 = round((float) ($load[1] ?? 0.0), 2);
        $load15 = round((float) ($load[2] ?? 0.0), 2);

        $percent = clamp(round(($load1 / max(1, $cores)) * 100, 1), 0.0, 100.0);

        if (is_readable('/proc/stat')) {
            $firstLine = @fgets(@fopen('/proc/stat', 'r'));
            if (is_string($firstLine) && preg_match('/^cpu\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/', $firstLine, $m)) {
                $idle = (int) $m[4] + (int) $m[5];
                $total = (int) $m[1] + (int) $m[2] + (int) $m[3] + $idle + (int) $m[6] + (int) $m[7] + (int) $m[8];

                $prev = Cache::get('rivocp:telemetry:cpu_prev');
                Cache::put('rivocp:telemetry:cpu_prev', ['idle' => $idle, 'total' => $total, 'ts' => $now], now()->addMinutes(5));

                if (is_array($prev) && isset($prev['total'], $prev['idle'])) {
                    $deltaTotal = $total - (int) $prev['total'];
                    $deltaIdle = $idle - (int) $prev['idle'];
                    if ($deltaTotal > 0) {
                        $percent = round(clamp((1.0 - ($deltaIdle / $deltaTotal)) * 100, 0.0, 100.0), 1);
                    }
                }
            }
        }

        return [
            'percent' => $percent,
            'cores' => $cores,
            'load_1' => $load1,
            'load_5' => $load5,
            'load_15' => $load15,
        ];
    }

    /**
     * @return array{interface: string, rx_kbps: float, tx_kbps: float, rx_total_gb: float, tx_total_gb: float}
     */
    private function sampleNetwork(float $now): array
    {
        $result = [
            'interface' => 'eth0',
            'rx_kbps' => 0.0,
            'tx_kbps' => 0.0,
            'rx_total_gb' => 0.0,
            'tx_total_gb' => 0.0,
        ];

        if (! is_readable('/proc/net/dev')) {
            return $result;
        }

        $content = @file_get_contents('/proc/net/dev');
        if (! is_string($content) || $content === '') {
            return $result;
        }

        $totalRx = 0;
        $totalTx = 0;
        $primaryIface = '';
        $primaryBytes = -1;

        foreach (explode("\n", $content) as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }
            [$iface, $rest] = explode(':', $line, 2);
            $iface = trim($iface);
            if ($iface === 'lo' || preg_match('/^(docker|br-|veth|virbr|tailscale)/', $iface)) {
                continue;
            }
            $cols = preg_split('/\s+/', trim($rest));
            if (! is_array($cols) || count($cols) < 9) {
                continue;
            }
            $rx = (int) $cols[0];
            $tx = (int) $cols[8];
            $totalRx += $rx;
            $totalTx += $tx;
            if (($rx + $tx) > $primaryBytes) {
                $primaryBytes = $rx + $tx;
                $primaryIface = $iface;
            }
        }

        if ($primaryIface !== '') {
            $result['interface'] = $primaryIface;
        }

        $gb = 1024 * 1024 * 1024;
        $result['rx_total_gb'] = round($totalRx / $gb, 2);
        $result['tx_total_gb'] = round($totalTx / $gb, 2);

        $prev = Cache::get('rivocp:telemetry:net_prev');
        Cache::put('rivocp:telemetry:net_prev', ['rx' => $totalRx, 'tx' => $totalTx, 'ts' => $now], now()->addMinutes(5));

        if (is_array($prev) && isset($prev['rx'], $prev['tx'], $prev['ts'])) {
            $dt = max(0.2, $now - (float) $prev['ts']);
            if ($dt <= 120.0) {
                $result['rx_kbps'] = round(max(0.0, ($totalRx - (int) $prev['rx']) / $dt / 1024), 1);
                $result['tx_kbps'] = round(max(0.0, ($totalTx - (int) $prev['tx']) / $dt / 1024), 1);
            }
        }

        return $result;
    }

    /**
     * @return array{mount: string, total_gb: float, used_gb: float, free_gb: float, used_pct: float}
     */
    private function sampleRootDisk(): array
    {
        $path = DIRECTORY_SEPARATOR === '/' ? '/' : base_path();
        $total = (float) (@disk_total_space($path) ?: 0);
        $free = (float) (@disk_free_space($path) ?: 0);
        $used = max(0.0, $total - $free);
        $gb = 1024 * 1024 * 1024;

        return [
            'mount' => '/',
            'total_gb' => round($total / $gb, 1),
            'used_gb' => round($used / $gb, 1),
            'free_gb' => round($free / $gb, 1),
            'used_pct' => $total > 0 ? round(($used / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<int, array{mount: string, fs: string, size: string, used: string, available: string, percent: int}>
     */
    private function readLiveDiskMounts(): array
    {
        $mounts = [];
        $candidates = DIRECTORY_SEPARATOR === '/' ? ['/', '/var', '/home', '/boot'] : [base_path()];
        $seenDevices = [];

        foreach ($candidates as $path) {
            if (! is_dir($path)) {
                continue;
            }
            $stat = @stat($path);
            $dev = is_array($stat) ? (string) ($stat['dev'] ?? $path) : $path;
            if (isset($seenDevices[$dev])) {
                continue;
            }
            $seenDevices[$dev] = true;

            $total = (float) (@disk_total_space($path) ?: 0);
            $free = (float) (@disk_free_space($path) ?: 0);
            if ($total <= 0) {
                continue;
            }
            $used = max(0.0, $total - $free);
            $gb = 1024 * 1024 * 1024;
            $mounts[] = [
                'mount' => DIRECTORY_SEPARATOR === '/' ? $path : '/',
                'fs' => 'local',
                'size' => round($total / $gb, 1) . 'G',
                'used' => round($used / $gb, 1) . 'G',
                'available' => round($free / $gb, 1) . 'G',
                'percent' => (int) round(($used / $total) * 100),
            ];
        }

        return $mounts;
    }

    private function readUptime(): string
    {
        if (! is_readable('/proc/uptime')) {
            return '—';
        }
        $raw = trim((string) @file_get_contents('/proc/uptime'));
        $seconds = (int) floor((float) explode(' ', $raw)[0]);
        if ($seconds <= 0) {
            return '—';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return "{$days}d {$hours}h {$mins}m";
        }
        if ($hours > 0) {
            return "{$hours}h {$mins}m";
        }

        return "{$mins}m";
    }
}
