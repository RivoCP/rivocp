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
     * @return array<string, mixed>|null
     */
    public function audit(string $agentUrl, string $token): ?array
    {
        try {
            $resp = Http::baseUrl(rtrim($agentUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->withoutVerifying()
                ->timeout(30)
                ->get('/api/v1/audit');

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
     * Fetch CrowdSec Hub items (`collections`, `scenarios`, `parsers`, `postoverflows`).
     *
     * @return array<string, array<int, array<string, mixed>>>|null
     */
    public function hubList(string $agentUrl, string $token, bool $all = true): ?array
    {
        try {
            $resp = Http::baseUrl(rtrim($agentUrl, '/'))
                ->withToken($token)
                ->acceptJson()
                ->withoutVerifying()
                ->timeout(30)
                ->get('/api/v1/hub', $all ? ['all' => '1'] : []);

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
