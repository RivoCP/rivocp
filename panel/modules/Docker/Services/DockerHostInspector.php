<?php

namespace RivoCP\Docker\Services;

/**
 * Inspects local Docker Engine & Compose v2 health, storage/disk usage,
 * containers, images, volumes, networks, and stack/container logs safely.
 */
final class DockerHostInspector
{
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

        $bin = trim((string) \rivo_shell_exec('command -v docker 2>/dev/null'));
        if ($bin === '') {
            return $summary;
        }
        $summary['installed'] = true;

        $systemdState = trim((string) \rivo_shell_exec('systemctl is-active docker 2>/dev/null'));
        $summary['systemd_active'] = ($systemdState === 'active');

        $composeVer = trim((string) \rivo_shell_exec('docker compose version --short 2>/dev/null'));
        $summary['compose_version'] = $composeVer;

        $ver = trim((string) \rivo_shell_exec('docker version --format "{{.Server.Version}}|{{.Server.APIVersion}}" 2>/dev/null'));
        if ($ver !== '' && str_contains($ver, '|')) {
            [$srvVer, $apiVer] = explode('|', $ver, 2);
            if (trim($srvVer) !== '') {
                $summary['running'] = true;
                $summary['socket_accessible'] = true;
                $summary['version'] = trim($srvVer);
                $summary['api_version'] = trim($apiVer);
            }
        }

        if (! $summary['running']) {
            return $summary;
        }

        $infoJson = \rivo_shell_exec('docker info --format "{{json .}}" 2>/dev/null');
        if (is_string($infoJson) && $infoJson !== '') {
            $info = json_decode($infoJson, true);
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
        }

        $volOut = trim((string) \rivo_shell_exec('docker volume ls -q 2>/dev/null'));
        $summary['volumes'] = $volOut === '' ? 0 : count(explode("\n", $volOut));

        $netOut = trim((string) \rivo_shell_exec('docker network ls -q 2>/dev/null'));
        $summary['networks'] = $netOut === '' ? 0 : count(explode("\n", $netOut));

        $dfRaw = trim((string) \rivo_shell_exec('docker system df --format "{{json .}}" 2>/dev/null'));
        if ($dfRaw !== '') {
            foreach (explode("\n", $dfRaw) as $line) {
                $row = json_decode($line, true);
                if (! is_array($row)) {
                    continue;
                }
                $summary['disk_usage'][] = [
                    'type' => (string) ($row['Type'] ?? ''),
                    'total' => (string) ($row['TotalCount'] ?? '0'),
                    'active' => (string) ($row['Active'] ?? '0'),
                    'size' => (string) ($row['Size'] ?? '0B'),
                    'reclaimable' => (string) ($row['Reclaimable'] ?? '0B'),
                ];
            }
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
        $raw = trim((string) \rivo_shell_exec('docker ps -a --format "{{json .}}" 2>/dev/null'));
        if ($raw === '') {
            return [];
        }
        $rows = [];
        foreach (explode("\n", $raw) as $line) {
            $r = json_decode($line, true);
            if (! is_array($r)) {
                continue;
            }
            $rows[] = [
                'id' => (string) ($r['ID'] ?? ''),
                'name' => (string) ($r['Names'] ?? ''),
                'image' => (string) ($r['Image'] ?? ''),
                'state' => strtolower((string) ($r['State'] ?? 'unknown')),
                'status' => (string) ($r['Status'] ?? ''),
                'ports' => (string) ($r['Ports'] ?? ''),
                'created' => (string) ($r['RunningFor'] ?? ($r['CreatedAt'] ?? '')),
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
        $raw = trim((string) \rivo_shell_exec('docker images --format "{{json .}}" 2>/dev/null'));
        if ($raw === '') {
            return [];
        }
        $rows = [];
        foreach (explode("\n", $raw) as $line) {
            $r = json_decode($line, true);
            if (! is_array($r)) {
                continue;
            }
            $rows[] = [
                'id' => (string) ($r['ID'] ?? ''),
                'repository' => (string) ($r['Repository'] ?? '<none>'),
                'tag' => (string) ($r['Tag'] ?? '<none>'),
                'size' => (string) ($r['Size'] ?? ''),
                'created' => (string) ($r['CreatedSince'] ?? ''),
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
        $raw = trim((string) \rivo_shell_exec('docker volume ls --format "{{json .}}" 2>/dev/null'));
        if ($raw === '') {
            return [];
        }
        $rows = [];
        foreach (explode("\n", $raw) as $line) {
            $r = json_decode($line, true);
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
        $raw = trim((string) \rivo_shell_exec('docker network ls --format "{{json .}}" 2>/dev/null'));
        if ($raw === '') {
            return [];
        }
        $rows = [];
        foreach (explode("\n", $raw) as $line) {
            $r = json_decode($line, true);
            if (! is_array($r)) {
                continue;
            }
            $rows[] = [
                'id' => (string) ($r['ID'] ?? ''),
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

        return (string) \rivo_shell_exec('docker logs --tail=' . $tail . ' ' . escapeshellarg($containerId) . ' 2>&1');
    }

    /**
     * @return array<int, array{name: string, service: string, state: string, status: string, ports: string}>
     */
    public static function stackContainers(string $stackName): array
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $stackName)) {
            return [];
        }

        $projectDir = "/opt/rivocp/stacks/{$stackName}";
        if (! is_dir($projectDir)) {
            return [];
        }

        $cmd = 'docker compose --project-directory ' . escapeshellarg($projectDir) . ' ps --all --format json 2>/dev/null';
        $raw = \rivo_shell_exec($cmd);
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $containers = [];
        foreach (explode("\n", trim($raw)) as $line) {
            $row = json_decode($line, true);
            if (! is_array($row)) {
                continue;
            }
            $containers[] = [
                'name' => (string) ($row['Name'] ?? ''),
                'service' => (string) ($row['Service'] ?? ''),
                'state' => (string) ($row['State'] ?? 'unknown'),
                'status' => (string) ($row['Status'] ?? ''),
                'ports' => (string) ($row['Publishers'] ?? ($row['Ports'] ?? '')),
            ];
        }

        return $containers;
    }

    public static function stackLogs(string $stackName, string $service = '', int $tail = 120): string
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $stackName)) {
            return '';
        }

        $projectDir = "/opt/rivocp/stacks/{$stackName}";
        if (! is_dir($projectDir)) {
            return '';
        }

        $tail = max(10, min(500, $tail));
        $cmd = 'docker compose --project-directory ' . escapeshellarg($projectDir) . ' logs --no-color --tail=' . $tail;
        if ($service !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $service)) {
            $cmd .= ' ' . escapeshellarg($service);
        }
        $cmd .= ' 2>&1';

        return (string) \rivo_shell_exec($cmd);
    }
}
