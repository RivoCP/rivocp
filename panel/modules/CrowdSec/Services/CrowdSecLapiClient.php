<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RivoCP\CrowdSec\Models\CrowdSecAllowlist;
use RivoCP\CrowdSec\Models\CrowdSecNode;

/**
 * CrowdSec LAPI v1 Client & Multi-Server Bouncer / Allowlist Config Generator.
 * Supports NFTables, UFW, NGINX, and Cloudflare Bouncers across multi-server clusters.
 */
class CrowdSecLapiClient
{
    private function client(CrowdSecNode $node): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $node->lapi_url, '/'))
            ->withHeaders(['X-Api-Key' => $node->decryptedApiKey()])
            ->acceptJson()
            ->timeout(10);
    }

    /**
     * Verify connectivity & bouncer API key against CrowdSec LAPI `/v1/decisions`.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(CrowdSecNode $node): array
    {
        if ($node->decryptedApiKey() === '') {
            return ['ok' => false, 'message' => 'Missing CrowdSec Bouncer API key'];
        }

        $resp = $this->client($node)->get('/v1/decisions', ['ip' => '127.0.0.1']);
        $ok = $resp->successful();
        $msg = $ok
            ? 'CrowdSec LAPI reachable (HTTP ' . $resp->status() . ')'
            : 'CrowdSec LAPI error (HTTP ' . $resp->status() . ')';

        $node->last_checked_at = now()->format('Y-m-d H:i:s');
        $node->last_status = $msg;
        $node->save();

        return ['ok' => $ok, 'message' => $msg];
    }

    /**
     * Fetch active live decisions from CrowdSec LAPI `/v1/decisions`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchLiveDecisions(CrowdSecNode $node): array
    {
        $resp = $this->client($node)->get('/v1/decisions');
        if (! $resp->successful()) {
            return [];
        }

        $json = $resp->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Generate Debian/Ubuntu setup commands & allowlist YAML for a CrowdSec node.
     *
     * @return array{bouncer_package: string, install_commands: array<int, string>, allowlist_yaml: string}
     */
    public function setupGuide(CrowdSecNode $node): array
    {
        $bouncerPkg = match ($node->bouncer_type) {
            'ufw', 'iptables' => 'crowdsec-firewall-bouncer-iptables',
            'nginx' => 'crowdsec-nginx-bouncer',
            'cloudflare' => 'crowdsec-cloudflare-bouncer',
            default => 'crowdsec-firewall-bouncer-nftables',
        };

        $collections = implode(' ', array_map('escapeshellarg', $node->collectionList()));

        $cmds = [
            "apt-get update && apt-get install -y crowdsec {$bouncerPkg}",
            "cscli collections install {$collections}",
            'systemctl enable --now crowdsec',
        ];

        $allowIps = CrowdSecAllowlist::query()
            ->where('active', 'y')
            ->whereIn('server_id', [0, (int) $node->server_id])
            ->pluck('cidr')
            ->all();

        $yamlLines = [
            'name: rivocp/allowlist',
            'description: "RivoCP managed trusted IP/CIDR allowlist"',
            'whitelist:',
            '  reason: "RivoCP trusted infrastructure"',
            '  cidr:',
        ];
        foreach ($allowIps ?: ['127.0.0.1/32', '::1/128'] as $cidr) {
            $yamlLines[] = '    - "' . $cidr . '"';
        }

        return [
            'bouncer_package' => $bouncerPkg,
            'install_commands' => $cmds,
            'allowlist_yaml' => implode("\n", $yamlLines) . "\n",
        ];
    }
}
