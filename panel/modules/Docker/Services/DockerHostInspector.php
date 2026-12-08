<?php

namespace RivoCP\Docker\Services;

/**
 * Inspects local Docker Engine & Compose v2 health, containers, and stack logs safely.
 */
final class DockerHostInspector
{
    /**
     * @return array{installed: bool, running: bool, version: string, compose_version: string, containers_running: int, containers_total: int, images: int, volumes: int}
     */
    public static function hostSummary(): array
    {
        $summary = [
            'installed' => false,
            'running' => false,
            'version' => '',
            'compose_version' => '',
            'containers_running' => 0,
            'containers_total' => 0,
            'images' => 0,
            'volumes' => 0,
        ];

        $bin = trim((string) @shell_exec('command -v docker 2>/dev/null'));
        if ($bin === '') {
            return $summary;
        }
        $summary['installed'] = true;

        $ver = trim((string) @shell_exec('docker version --format "{{.Server.Version}}" 2>/dev/null'));
        if ($ver !== '') {
            $summary['running'] = true;
            $summary['version'] = $ver;
        }

        $composeVer = trim((string) @shell_exec('docker compose version --short 2>/dev/null'));
        $summary['compose_version'] = $composeVer;

        if (! $summary['running']) {
            return $summary;
        }

        $infoJson = @shell_exec('docker info --format "{{json .}}" 2>/dev/null');
        if (is_string($infoJson) && $infoJson !== '') {
            $info = json_decode($infoJson, true);
            if (is_array($info)) {
                $summary['containers_running'] = (int) ($info['ContainersRunning'] ?? 0);
                $summary['containers_total'] = (int) ($info['Containers'] ?? 0);
                $summary['images'] = (int) ($info['Images'] ?? 0);
            }
        }

        $volOut = trim((string) @shell_exec('docker volume ls -q 2>/dev/null'));
        $summary['volumes'] = $volOut === '' ? 0 : count(explode("\n", $volOut));

        return $summary;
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
        $raw = @shell_exec($cmd);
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

        return (string) @shell_exec($cmd);
    }
}
