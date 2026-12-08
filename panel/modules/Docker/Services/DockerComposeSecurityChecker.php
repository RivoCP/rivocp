<?php

namespace RivoCP\Docker\Services;

/**
 * Static security & syntax checker for docker compose.yaml definitions.
 */
final class DockerComposeSecurityChecker
{
    /**
     * @return array<int, array{level: string, message: string}>
     */
    public static function analyze(string $composeYaml, string $proxyMode = 'nginx'): array
    {
        $findings = [];
        $yaml = trim($composeYaml);

        if ($yaml === '') {
            return [['level' => 'danger', 'message' => 'compose.yaml ist leer.']];
        }

        if (! preg_match('/^services\s*:/m', $yaml)) {
            $findings[] = ['level' => 'danger', 'message' => 'Kein Top-Level `services:`-Block gefunden.'];
        }

        if (preg_match('/\t/', $yaml)) {
            $findings[] = ['level' => 'danger', 'message' => 'YAML enthält Tabulator-Zeichen (bitte nur Leerzeichen zur Einrückung nutzen).'];
        }

        if (preg_match('/^\s*privileged\s*:\s*true\b/mi', $yaml)) {
            $findings[] = ['level' => 'danger', 'message' => '`privileged: true` erkannt — Container erhält volle Root-Rechte auf dem Host!'];
        }

        if (str_contains($yaml, '/var/run/docker.sock')) {
            $findings[] = ['level' => 'warning', 'message' => 'Mount von `/var/run/docker.sock` erkannt — gewährt Root-äquivalenten Zugriff auf Docker.'];
        }

        if (preg_match('/^\s*network_mode\s*:\s*["\']?host["\']?\b/mi', $yaml)) {
            $findings[] = ['level' => 'warning', 'message' => '`network_mode: host` umgeht die Container-Netzwerkisolation.'];
        }

        if (preg_match('/SYS_ADMIN/i', $yaml)) {
            $findings[] = ['level' => 'warning', 'message' => 'Linux-Capability `SYS_ADMIN` erkannt — nur verwenden, wenn zwingend erforderlich.'];
        }

        if ($proxyMode !== 'none' && preg_match('/-\s*["\']?(?:0\.0\.0\.0:)?\d{2,5}:\d{2,5}["\']?/', $yaml)) {
            if (! preg_match('/-\s*["\']?127\.0\.0\.1:\d{2,5}:\d{2,5}["\']?/', $yaml)) {
                $findings[] = ['level' => 'warning', 'message' => 'Port-Binding ohne `127.0.0.1:` erkannt — bei aktivem Reverse Proxy Ports bevorzugt an `127.0.0.1:<Port>:<ContainerPort>` binden.'];
            }
        }

        if (str_contains($yaml, 'CHANGE_ME')) {
            $findings[] = ['level' => 'warning', 'message' => 'Platzhalter `CHANGE_ME` noch in compose.yaml enthalten.'];
        }

        return $findings;
    }

    /**
     * Extract service names from a compose.yaml string.
     *
     * @return array<int, string>
     */
    public static function extractServiceNames(string $composeYaml): array
    {
        $services = [];
        $inServices = false;
        $indent = null;

        foreach (explode("\n", str_replace("\r\n", "\n", $composeYaml)) as $line) {
            if (preg_match('/^services\s*:/', $line)) {
                $inServices = true;
                continue;
            }
            if (! $inServices) {
                continue;
            }
            if (preg_match('/^[a-zA-Z0-9_-]+\s*:/', $line)) {
                break; // next top-level key (e.g. volumes:, networks:)
            }
            if (preg_match('/^(\s+)([a-zA-Z0-9][a-zA-Z0-9._-]*)\s*:/', $line, $m)) {
                $len = strlen($m[1]);
                if ($indent === null) {
                    $indent = $len;
                }
                if ($len === $indent) {
                    $services[] = $m[2];
                }
            }
        }

        return array_values(array_unique($services));
    }
}
