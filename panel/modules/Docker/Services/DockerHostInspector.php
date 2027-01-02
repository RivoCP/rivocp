<?php

namespace RivoCP\Docker\Services;

/**
 * Inspects local Docker Engine & Compose v2 health, storage/disk usage,
 * containers, images, volumes, networks, and container logs safely.
 *
 * Uses the Docker Engine REST API directly over `/var/run/docker.sock` via PHP cURL
 * (`CURLOPT_UNIX_SOCKET_PATH`), so it works cleanly even when `shell_exec()` is disabled
 * in hardened PHP-FPM (`disable_functions`).
 */
final class DockerHostInspector
{
    private const SOCKET_PATH = '/var/run/docker.sock';

    /**
     * @return array{
     *   installed: bool,
     *   running: bool,
     *   systemd_active: bool,
     *   socket_accessible: bool,
     *   version: string,
     *   api_version: string,
     *   compose_version: string,
     *   storage_driver: string,
     *   cgroup_version: string,
     *   docker_root_dir: string,
     *   os_name: string,
     *   kernel_version: string,
     *   cpus: int,
     *   mem_total_gb: float,
     *   containers_running: int,
     *   containers_stopped: int,
     *   containers_paused: int,
     *   containers_total: int,
     *   images: int,
     *   volumes: int,
     *   networks: int,
     *   disk_usage: array<int, array{type: string, total: string, active: string, size: string, reclaimable: string}>
     * }
     */
    public static function hostSummary(): array
    {
        $summary = [
            'installed' => false,
            'running' => false,
            'systemd_active' => false,
            'socket_accessible' => false,
            'version' => '',
            'api_version' => '',
            'compose_version' => '',
            'storage_driver' => '',
            'cgroup_version' => '',
            'docker_root_dir' => '/var/lib/docker',
            'os_name' => '',
            'kernel_version' => '',
            'cpus' => 0,
            'mem_total_gb' => 0.0,
            'containers_running' => 0,
            'containers_stopped' => 0,
            'containers_paused' => 0,
            'containers_total' => 0,
            'images' => 0,
            'volumes' => 0,
            'networks' => 0,
            'disk_usage' => [],
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            return $summary;
        }

        $installed = is_executable('/usr/bin/docker')
            || is_executable('/usr/local/bin/docker')
            || file_exists(self::SOCKET_PATH);
        if (! $installed) {
            return $summary;
        }
        $summary['installed'] = true;
        $summary['compose_version'] = self::detectComposeVersion();

        // 1. Query Docker Engine via Unix socket REST API (works without shell_exec)
        $verJson = self::socketGetJson('/version');
        if (is_array($verJson) && ! empty($verJson['Version'])) {
            $summary['running'] = true;
            $summary['systemd_active'] = true;
            $summary['socket_accessible'] = true;
            $summary['version'] = (string) $verJson['Version'];
            $summary['api_version'] = (string) ($verJson['ApiVersion'] ?? '');
        } else {
            // Optional fallback via shell_exec if enabled
            $ver = trim((string) \rivo_shell_exec('docker version --format "{{.Server.Version}}|{{.Server.APIVersion}}" 2>/dev/null'));
            if ($ver !== '' && str_contains($ver, '|')) {
                [$srvVer, $apiVer] = explode('|', $ver, 2);
                if (trim($srvVer) !== '') {
                    $summary['running'] = true;
                    $summary['systemd_active'] = true;
                    $summary['socket_accessible'] = true;
                    $summary['version'] = trim($srvVer);
                    $summary['api_version'] = trim($apiVer);
                }
            }
        }

        if (! $summary['running']) {
            return $summary;
        }

        $info = self::socketGetJson('/info');
        if (is_array($info)) {
            $summary['containers_running'] = (int) ($info['ContainersRunning'] ?? 0);
            $summary['containers_stopped'] = (int) ($info['ContainersStopped'] ?? 0);
            $summary['containers_paused'] = (int) ($info['ContainersPaused'] ?? 0);
            $summary['containers_total'] = (int) ($info['Containers'] ?? 0);
            $summary['images'] = (int) ($info['Images'] ?? 0);
            $summary['storage_driver'] = (string) ($info['Driver'] ?? '');
            $summary['cgroup_version'] = (string) ($info['CgroupVersion'] ?? '');
            $summary['docker_root_dir'] = (string) ($info['DockerRootDir'] ?? '/var/lib/docker');
            $summary['os_name'] = (string) ($info['OperatingSystem'] ?? '');
            $summary['kernel_version'] = (string) ($info['KernelVersion'] ?? '');
            $summary['cpus'] = (int) ($info['NCPU'] ?? 0);
            $memBytes = (float) ($info['MemTotal'] ?? 0);
            $summary['mem_total_gb'] = $memBytes > 0 ? round($memBytes / (1024 * 1024 * 1024), 1) : 0.0;
        }

        $vols = self::socketGetJson('/volumes');
        if (is_array($vols) && is_array($vols['Volumes'] ?? null)) {
            $summary['volumes'] = count($vols['Volumes']);
        }

        $nets = self::socketGetJson('/networks');
        if (is_array($nets)) {
            $summary['networks'] = count($nets);
        }

        $df = self::socketGetJson('/system/df', 5);
        if (is_array($df)) {
            $imgList = is_array($df['Images'] ?? null) ? $df['Images'] : [];
            $imgSize = array_sum(array_map(fn ($i): int => (int) ($i['Size'] ?? 0), $imgList));
            $imgActive = count(array_filter($imgList, fn ($i): bool => (int) ($i['Containers'] ?? 0) > 0));
            $summary['disk_usage'][] = [
                'type' => 'Images',
                'total' => (string) count($imgList),
                'active' => (string) $imgActive,
                'size' => self::formatBytes($imgSize),
                'reclaimable' => '—',
            ];

            $cList = is_array($df['Containers'] ?? null) ? $df['Containers'] : [];
            $cSize = array_sum(array_map(fn ($c): int => (int) ($c['SizeRw'] ?? 0), $cList));
            $cActive = count(array_filter($cList, fn ($c): bool => strtolower((string) ($c['State'] ?? '')) === 'running'));
            $summary['disk_usage'][] = [
                'type' => 'Containers',
                'total' => (string) count($cList),
                'active' => (string) $cActive,
                'size' => self::formatBytes($cSize),
                'reclaimable' => '—',
            ];

            $vList = is_array($df['Volumes'] ?? null) ? $df['Volumes'] : [];
            $vSize = array_sum(array_map(fn ($v): int => max(0, (int) ($v['UsageData']['Size'] ?? 0)), $vList));
            $vActive = count(array_filter($vList, fn ($v): bool => (int) ($v['UsageData']['RefCount'] ?? 0) > 0));
            $summary['disk_usage'][] = [
                'type' => 'Local Volumes',
                'total' => (string) count($vList),
                'active' => (string) $vActive,
                'size' => self::formatBytes($vSize),
                'reclaimable' => '—',
            ];
        }

        return $summary;
    }

    /**
     * @return array<int, array{id: string, name: string, image: string, state: string, status: string, ports: string, created: string}>
     */
    public static function allContainers(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }

        $json = self::socketGetJson('/containers/json?all=1');
        if (! is_array($json)) {
            return [];
        }

        $rows = [];
        foreach ($json as $r) {
            if (! is_array($r)) {
                continue;
            }
            $names = is_array($r['Names'] ?? null) ? $r['Names'] : [];
            $name = ltrim((string) ($names[0] ?? ''), '/');
            $ports = [];
            foreach (is_array($r['Ports'] ?? null) ? $r['Ports'] : [] as $p) {
                if (! is_array($p)) {
                    continue;
                }
                $pub = ! empty($p['PublicPort']) ? (($p['IP'] ?? '0.0.0.0') . ':' . $p['PublicPort'] . '->') : '';
                $ports[] = $pub . ($p['PrivatePort'] ?? '') . '/' . ($p['Type'] ?? 'tcp');
            }
            $createdTs = (int) ($r['Created'] ?? 0);
            $rows[] = [
                'id' => substr((string) ($r['Id'] ?? ''), 0, 12),
                'name' => $name,
                'image' => (string) ($r['Image'] ?? ''),
                'state' => strtolower((string) ($r['State'] ?? 'unknown')),
                'status' => (string) ($r['Status'] ?? ''),
                'ports' => implode(', ', array_unique($ports)),
                'created' => $createdTs > 0 ? gmdate('Y-m-d H:i', $createdTs) : '',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{id: string, repository: string, tag: string, size: string, created: string}>
     */
    public static function allImages(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }

        $json = self::socketGetJson('/images/json');
        if (! is_array($json)) {
            return [];
        }

        $rows = [];
        foreach ($json as $r) {
            if (! is_array($r)) {
                continue;
            }
            $tags = is_array($r['RepoTags'] ?? null) && ! empty($r['RepoTags']) ? $r['RepoTags'] : ['<none>:<none>'];
            $first = (string) $tags[0];
            $parts = explode(':', $first, 2);
            $createdTs = (int) ($r['Created'] ?? 0);
            $rows[] = [
                'id' => substr(str_replace('sha256:', '', (string) ($r['Id'] ?? '')), 0, 12),
                'repository' => $parts[0] ?: '<none>',
                'tag' => $parts[1] ?? '<none>',
                'size' => self::formatBytes((int) ($r['Size'] ?? 0)),
                'created' => $createdTs > 0 ? gmdate('Y-m-d', $createdTs) : '',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{name: string, driver: string, mountpoint: string}>
     */
    public static function allVolumes(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }

        $json = self::socketGetJson('/volumes');
        $vols = is_array($json['Volumes'] ?? null) ? $json['Volumes'] : [];
        $rows = [];
        foreach ($vols as $r) {
            if (! is_array($r)) {
                continue;
            }
            $rows[] = [
                'name' => (string) ($r['Name'] ?? ''),
                'driver' => (string) ($r['Driver'] ?? 'local'),
                'mountpoint' => (string) ($r['Mountpoint'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{id: string, name: string, driver: string, scope: string}>
     */
    public static function allNetworks(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }

        $json = self::socketGetJson('/networks');
        if (! is_array($json)) {
            return [];
        }

        $rows = [];
        foreach ($json as $r) {
            if (! is_array($r)) {
                continue;
            }
            $rows[] = [
                'id' => substr((string) ($r['Id'] ?? ''), 0, 12),
                'name' => (string) ($r['Name'] ?? ''),
                'driver' => (string) ($r['Driver'] ?? ''),
                'scope' => (string) ($r['Scope'] ?? ''),
            ];
        }

        return $rows;
    }

    public static function containerLogs(string $containerId, int $tail = 120): string
    {
        if (PHP_OS_FAMILY === 'Windows' || ! preg_match('/^[a-zA-Z0-9_.-]{2,64}$/', $containerId)) {
            return '';
        }
        $tail = max(10, min(400, $tail));
        $raw = self::socketGetRaw('/containers/' . rawurlencode($containerId) . '/logs?stdout=1&stderr=1&tail=' . $tail, 5);
        if ($raw === null) {
            return '';
        }

        // Strip Docker 8-byte multiplexed stream headers if present
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $raw);
    }

    /**
     * @return array<int, array{name: string, service: string, state: string, status: string, ports: string}>
     */
    public static function stackContainers(string $stackName): array
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $stackName)) {
            return [];
        }

        $filters = rawurlencode(json_encode(['label' => ["com.docker.compose.project={$stackName}"]]) ?: '{}');
        $json = self::socketGetJson('/containers/json?all=1&filters=' . $filters);
        if (! is_array($json)) {
            return [];
        }

        $containers = [];
        foreach ($json as $row) {
            if (! is_array($row)) {
                continue;
            }
            $names = is_array($row['Names'] ?? null) ? $row['Names'] : [];
            $containers[] = [
                'name' => ltrim((string) ($names[0] ?? ''), '/'),
                'service' => (string) ($row['Labels']['com.docker.compose.service'] ?? ''),
                'state' => (string) ($row['State'] ?? 'unknown'),
                'status' => (string) ($row['Status'] ?? ''),
                'ports' => '',
            ];
        }

        return $containers;
    }

    public static function stackLogs(string $stackName, string $service = '', int $tail = 120): string
    {
        $containers = self::stackContainers($stackName);
        if (empty($containers)) {
            return '';
        }
        $out = [];
        foreach ($containers as $c) {
            if ($service !== '' && $c['service'] !== $service) {
                continue;
            }
            $out[] = "=== {$c['name']} ===\n" . self::containerLogs($c['name'], $tail);
        }

        return implode("\n\n", $out);
    }

    /**
     * @return array<string, mixed>|array<int, mixed>|null
     */
    private static function socketGetJson(string $path, int $timeout = 3): ?array
    {
        $raw = self::socketGetRaw($path, $timeout);
        if ($raw === null || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function socketGetRaw(string $path, int $timeout = 3): ?string
    {
        if (! file_exists(self::SOCKET_PATH) || ! is_readable(self::SOCKET_PATH) || ! function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init('http://localhost' . $path);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_UNIX_SOCKET_PATH => self::SOCKET_PATH,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return is_string($body) && $code >= 200 && $code < 300 ? $body : null;
    }

    private static function detectComposeVersion(): string
    {
        $dpkg = '/var/lib/dpkg/status';
        if (is_file($dpkg) && is_readable($dpkg)) {
            $raw = @file_get_contents($dpkg);
            if (is_string($raw) && preg_match('/Package:\s+docker-compose-plugin\R(?:.*\R)*?Version:\s*([^\r\n]+)/', $raw, $m)) {
                return trim(preg_replace('/^\d+:|[-~].*$/', '', $m[1]) ?? $m[1]);
            }
        }
        if (is_executable('/usr/libexec/docker/cli-plugins/docker-compose')) {
            return 'v2';
        }

        return '';
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float) $bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }

        return round($val, 1) . ' ' . $units[$i];
    }
}
