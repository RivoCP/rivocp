<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Support\Facades\Http;

/**
 * HTTP Client for `crowdsec-node-agent` (gOOvER/crowdsec-web-ui/agent)
 * supporting Server Audit (`/api/v1/audit`), Hub Marketplace (`/api/v1/hub`,
 * `/api/v1/hub/install`, `/api/v1/hub/remove`, `/api/v1/hub/update`,
 * `/api/v1/hub/upgrade`), and service reload (`/api/v1/service/reload`).
 */
class CrowdSecNodeAgentClient
{
    /**
     * Auto-detect local `crowdsec-node-agent` from `/etc/crowdsec-node-agent.env` (if readable).
     *
     * @return array{url: string, token: string}|null
     */
    public function detectLocalNodeAgent(string $envPath = '/etc/crowdsec-node-agent.env'): ?array
    {
        if (! is_file($envPath) || ! is_readable($envPath)) {
            return null;
        }

        $raw = @file_get_contents($envPath);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $token = '';
        $port = '8095';
        foreach (preg_split('/\r?\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if ($k === 'AGENT_TOKEN' && $v !== '') {
                $token = $v;
            } elseif ($k === 'AGENT_LISTEN' && str_contains($v, ':')) {
                $parts = explode(':', $v);
                $p = end($parts);
                if (is_string($p) && ctype_digit($p)) {
                    $port = $p;
                }
            }
        }

        if ($token === '') {
            return null;
        }

        return [
            'url' => 'http://127.0.0.1:' . $port,
            'token' => $token,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function audit(string $agentUrl, string $token): ?array
    {
        $res = $this->auditDetailed($agentUrl, $token);

        return $res['ok'] ? $res['data'] : null;
    }

    /**
     * @return array{ok: bool, data: ?array<string, mixed>, error: string, status: int}
     */
    public function auditDetailed(string $agentUrl, string $token): array
    {
        return $this->getDetailed($agentUrl, $token, '/api/v1/audit', [], 30);
    }

    /**
     * Fetch CrowdSec Hub items (`collections`, `scenarios`, `parsers`, `postoverflows`).
     *
     * @return array<string, array<int, array<string, mixed>>>|null
     */
    public function hubList(string $agentUrl, string $token, bool $all = true): ?array
    {
        $res = $this->hubListDetailed($agentUrl, $token, $all);

        return $res['ok'] ? $res['data'] : null;
    }

    /**
     * @return array{ok: bool, data: ?array<string, mixed>, error: string, status: int}
     */
    public function hubListDetailed(string $agentUrl, string $token, bool $all = true): array
    {
        return $this->getDetailed($agentUrl, $token, '/api/v1/hub', $all ? ['all' => '1'] : [], 30);
    }

    /**
     * @param  array<string, string>  $query
     * @return array{ok: bool, data: ?array<string, mixed>, error: string, status: int}
     */
    private function getDetailed(string $agentUrl, string $token, string $path, array $query, int $timeout): array
    {
        try {
            $resp = Http::baseUrl(rtrim($agentUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->withoutVerifying()
                ->timeout($timeout)
                ->get($path, $query);

            if (! $resp->successful()) {
                $status = $resp->status();
                $apiErr = trim((string) ($resp->json('error') ?? $resp->json('detail') ?? ''));
                $hint = match (true) {
                    $status === 403 && stripos($apiErr, 'IP') !== false => "HTTP 403 ({$apiErr}) — Bitte die IP dieses RivoCP-Servers in AGENT_ALLOWED_IPS auf dem Ziel-Node ergänzen (oder den 1-Zeilen-Enrollment-Befehl erneut ausführen).",
                    $status === 401 => 'HTTP 401 — Agent-Token ungültig (Node bitte neu enrollen).',
                    default => "HTTP {$status}" . ($apiErr !== '' ? ": {$apiErr}" : ''),
                };

                return ['ok' => false, 'data' => null, 'error' => $hint, 'status' => $status];
            }

            $json = $resp->json();

            return is_array($json)
                ? ['ok' => true, 'data' => $json, 'error' => '', 'status' => $resp->status()]
                : ['ok' => false, 'data' => null, 'error' => 'Invalid JSON response from agent', 'status' => $resp->status()];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'timed out') !== false || stripos($msg, 'Operation timed out') !== false) {
                $msg = "Zeitüberschreitung zu {$agentUrl} — Port in Firewall/UFW auf dem Ziel-Server für diesen RivoCP-Server freigeben.";
            } elseif (stripos($msg, 'Failed to connect') !== false || stripos($msg, 'Connection refused') !== false) {
                $msg = "Verbindung zu {$agentUrl} abgelehnt — prüfe ob crowdsec-node-agent läuft und auf diesem Port lauscht.";
            }

            return ['ok' => false, 'data' => null, 'error' => $msg, 'status' => 0];
        }
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function hubInstall(string $agentUrl, string $token, string $type, string $name): array
    {
        return $this->postHubAction($agentUrl, $token, '/api/v1/hub/install', [
            'type' => $type,
            'name' => $name,
        ], 90);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function hubRemove(string $agentUrl, string $token, string $type, string $name): array
    {
        return $this->postHubAction($agentUrl, $token, '/api/v1/hub/remove', [
            'type' => $type,
            'name' => $name,
        ], 60);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function hubUpdate(string $agentUrl, string $token): array
    {
        return $this->postHubAction($agentUrl, $token, '/api/v1/hub/update', [], 60);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function hubUpgrade(string $agentUrl, string $token): array
    {
        return $this->postHubAction($agentUrl, $token, '/api/v1/hub/upgrade', [], 90);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function reloadService(string $agentUrl, string $token): array
    {
        return $this->postHubAction($agentUrl, $token, '/api/v1/service/reload', [], 30);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, output: string}
     */
    private function postHubAction(string $agentUrl, string $token, string $path, array $payload, int $timeout): array
    {
        try {
            $resp = Http::baseUrl(rtrim($agentUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->withoutVerifying()
                ->timeout($timeout)
                ->post($path, $payload);

            if (! $resp->successful()) {
                $err = (string) ($resp->json('error') ?? $resp->json('details') ?? ('HTTP ' . $resp->status()));

                return ['ok' => false, 'output' => $err];
            }

            return [
                'ok' => true,
                'output' => (string) ($resp->json('output') ?? 'OK'),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'output' => $e->getMessage()];
        }
    }
}
