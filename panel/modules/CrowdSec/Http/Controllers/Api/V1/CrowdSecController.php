<?php

namespace RivoCP\CrowdSec\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RivoUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\CrowdSec\Models\CrowdSecAllowlist;
use RivoCP\CrowdSec\Models\CrowdSecDecision;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use RivoCP\CrowdSec\Services\CrowdSecLapiClient;

class CrowdSecController extends Controller
{
    private function requireAdmin(Request $request): void
    {
        /** @var RivoUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);
    }

    /**
     * List all CrowdSec LAPI / Agent nodes across the cluster (Admin only).
     */
    public function nodes(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json([
            'data' => CrowdSecNode::query()->orderBy('id')->get(),
        ]);
    }

    /**
     * Register a CrowdSec node (LAPI Master, Agent, or Standalone). Bouncer API key is encrypted at rest.
     */
    public function storeNode(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:128'],
            'role' => ['required', 'string', 'in:lapi_master,agent,standalone'],
            'lapi_url' => ['required', 'url', 'max:255'],
            'bouncer_api_key' => ['sometimes', 'nullable', 'string', 'max:512'],
            'bouncer_type' => ['required', 'string', 'in:nftables,ufw,nginx,cloudflare,multi'],
            'collections' => ['sometimes', 'nullable', 'string'],
            'console_enrolled' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $node = new CrowdSecNode([
            'server_id' => $validated['server_id'],
            'name' => $validated['name'],
            'role' => $validated['role'],
            'lapi_url' => $validated['lapi_url'],
            'bouncer_type' => $validated['bouncer_type'],
            'collections' => $validated['collections'] ?? 'crowdsecurity/linux,crowdsecurity/sshd,crowdsecurity/nginx,crowdsecurity/postfix,crowdsecurity/dovecot',
            'console_enrolled' => $validated['console_enrolled'] ?? 'n',
            'active' => $validated['active'] ?? 'y',
        ]);
        if (! empty($validated['bouncer_api_key'])) {
            $node->setPlainApiKey($validated['bouncer_api_key']);
        }
        $node->save();

        return response()->json(['data' => $node], 201);
    }

    /**
     * Verify connectivity & API key against a CrowdSec LAPI node.
     */
    public function verifyNode(Request $request, int $id, CrowdSecLapiClient $lapi): JsonResponse
    {
        $this->requireAdmin($request);
        $node = CrowdSecNode::query()->where('id', $id)->firstOrFail();

        return response()->json(['data' => $lapi->verify($node)]);
    }

    /**
     * Get install commands, bouncer package & allowlist YAML for a CrowdSec node.
     */
    public function setupNode(Request $request, int $id, CrowdSecLapiClient $lapi): JsonResponse
    {
        $this->requireAdmin($request);
        $node = CrowdSecNode::query()->where('id', $id)->firstOrFail();

        return response()->json(['data' => $lapi->setupGuide($node)]);
    }

    /**
     * Fetch live active decisions directly from the CrowdSec LAPI endpoint.
     */
    public function liveDecisions(Request $request, int $id, CrowdSecLapiClient $lapi): JsonResponse
    {
        $this->requireAdmin($request);
        $node = CrowdSecNode::query()->where('id', $id)->firstOrFail();

        return response()->json(['data' => $lapi->fetchLiveDecisions($node)]);
    }

    /**
     * List managed CrowdSec decisions (bans / captchas).
     */
    public function decisions(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json([
            'data' => CrowdSecDecision::query()->orderByDesc('id')->get(),
        ]);
    }

    /**
     * Create a manual CrowdSec decision (ban / captcha / throttle).
     */
    public function storeDecision(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        $validated = $request->validate([
            'server_id' => ['sometimes', 'integer', 'min:0'],
            'node_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'scope' => ['sometimes', 'string', 'in:Ip,Range,Country,AS'],
            'value' => ['required', 'string', 'max:128'],
            'decision_type' => ['sometimes', 'string', 'in:ban,captcha,throttle'],
            'duration' => ['sometimes', 'string', 'max:16'],
            'reason' => ['sometimes', 'string', 'max:255'],
        ]);

        $decision = CrowdSecDecision::create([
            'server_id' => $validated['server_id'] ?? 0,
            'node_id' => $validated['node_id'] ?? null,
            'scope' => $validated['scope'] ?? 'Ip',
            'value' => $validated['value'],
            'decision_type' => $validated['decision_type'] ?? 'ban',
            'duration' => $validated['duration'] ?? '24h',
            'reason' => $validated['reason'] ?? 'manual',
            'origin' => 'rivocp',
            'active' => 'y',
        ]);

        return response()->json(['data' => $decision], 201);
    }

    /**
     * Unban / remove a CrowdSec decision.
     */
    public function destroyDecision(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        CrowdSecDecision::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List trusted IP/CIDR allowlist entries.
     */
    public function allowlists(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json([
            'data' => CrowdSecAllowlist::query()->orderBy('cidr')->get(),
        ]);
    }

    /**
     * Add a trusted IP/CIDR to the CrowdSec allowlist (server_id=0 applies cluster-wide).
     */
    public function storeAllowlist(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        $validated = $request->validate([
            'server_id' => ['sometimes', 'integer', 'min:0'],
            'cidr' => ['required', 'string', 'max:64'],
            'label' => ['sometimes', 'string', 'max:128'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $entry = CrowdSecAllowlist::create([
            'server_id' => $validated['server_id'] ?? 0,
            'cidr' => $validated['cidr'],
            'label' => $validated['label'] ?? '',
            'active' => $validated['active'] ?? 'y',
        ]);

        return response()->json(['data' => $entry], 201);
    }

    /**
     * Remove an allowlist entry.
     */
    public function destroyAllowlist(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        CrowdSecAllowlist::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * Receive an automatic fleet enrollment request from an external `crowdsec-node-agent` host.
     * Authenticated via a short-lived Bearer enrollment token generated in RivoCP (Nodes & Fleet).
     */
    public function enrollAgent(Request $request): JsonResponse
    {
        $bearer = trim((string) $request->bearerToken());
        if ($bearer === '') {
            app(\App\Services\RivoAuthLogService::class)->logFailedApiAuth('enrollment', $request, 'missing_enrollment_token');

            return response()->json(['error' => 'Missing enrollment Bearer token'], 401);
        }

        $svc = \App\Models\IntegratedService::forService('crowdsec_web_ui');
        $cfg = ($svc && is_array($svc->config_json)) ? $svc->config_json : [];
        $tokens = is_array($cfg['enrollment_tokens'] ?? null) ? $cfg['enrollment_tokens'] : [];

        $now = time();
        $bearerHash = hash('sha256', $bearer);
        $matched = false;
        $validTokens = [];
        foreach ($tokens as $tok) {
            if (! is_array($tok) || empty($tok['hash']) || empty($tok['expires_at'])) {
                continue;
            }
            if ((int) $tok['expires_at'] < $now) {
                continue;
            }
            $validTokens[] = $tok;
            if (hash_equals((string) $tok['hash'], $bearerHash)) {
                $matched = true;
            }
        }

        if (! $matched || ! $svc) {
            app(\App\Services\RivoAuthLogService::class)->logFailedApiAuth('enrollment', $request, 'invalid_enrollment_token');

            return response()->json(['error' => 'Invalid or expired enrollment token'], 401);
        }

        $validated = $request->validate([
            'hostname' => ['required', 'string', 'max:128'],
            'agentUrl' => ['required', 'url', 'max:255'],
            'agentToken' => ['required', 'string', 'min:8', 'max:256'],
            'remoteIp' => ['nullable', 'string', 'max:64'],
            'os' => ['nullable', 'string', 'max:32'],
            'arch' => ['nullable', 'string', 'max:32'],
            'crowdsecVersion' => ['nullable', 'string', 'max:64'],
            'agentVersion' => ['nullable', 'string', 'max:64'],
        ]);

        $scheme = strtolower((string) parse_url($validated['agentUrl'], PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return response()->json(['error' => 'Invalid agentUrl scheme'], 422);
        }

        // Reject duplicate enrollment if this host is already a RivoCP cluster server
        $normHost = strtolower(trim($validated['hostname']));
        $existsAsRivo = \App\Models\Server::query()
            ->where('active', 1)
            ->pluck('server_name')
            ->contains(fn (string $s): bool => strtolower(trim($s)) === $normHost);
        if ($existsAsRivo) {
            return response()->json([
                'status' => 'already_managed',
                'message' => "Host {$validated['hostname']} is already managed natively as a RivoCP cluster node.",
            ], 409);
        }

        // If already enrolled in external_servers (same hostname or agentUrl), refresh credentials/URL in-place instead of failing with 409
        $normUrl = rtrim(strtolower($validated['agentUrl']), '/');
        $cleanUrl = rtrim($validated['agentUrl'], '/');
        $externals = is_array($cfg['external_servers'] ?? null) ? $cfg['external_servers'] : [];
        foreach ($externals as $idx => $ext) {
            if (! is_array($ext)) {
                continue;
            }
            $extName = strtolower(trim((string) ($ext['name'] ?? '')));
            $extUrl = rtrim(strtolower((string) ($ext['agent_url'] ?? ($ext['lapi_url'] ?? ''))), '/');
            if ($extName === $normHost || ($extUrl !== '' && $extUrl === $normUrl)) {
                $externals[$idx]['lapi_url'] = $cleanUrl;
                $externals[$idx]['agent_url'] = $cleanUrl;
                $externals[$idx]['agent_token_enc'] = encrypt($validated['agentToken']);
                $externals[$idx]['mode'] = 'node_agent';
                $externals[$idx]['os'] = (string) ($validated['os'] ?? ($ext['os'] ?? 'linux'));
                $externals[$idx]['arch'] = (string) ($validated['arch'] ?? ($ext['arch'] ?? 'amd64'));
                $externals[$idx]['crowdsec_version'] = (string) ($validated['crowdsecVersion'] ?? ($ext['crowdsec_version'] ?? ''));
                $cfg['enrollment_tokens'] = $validTokens;
                $cfg['external_servers'] = $externals;
                $svc->config_json = $cfg;
                $svc->save();

                \Illuminate\Support\Facades\Cache::forget('rivocp:crowdsec:agent_online:' . hash('sha256', $cleanUrl));

                return response()->json([
                    'status' => 'updated',
                    'id' => (string) ($ext['id'] ?? ''),
                    'hostname' => $validated['hostname'],
                    'message' => "Host {$validated['hostname']} re-enrolled and refreshed.",
                ], 200);
            }
        }

        $pending = is_array($cfg['pending_enrollments'] ?? null) ? $cfg['pending_enrollments'] : [];
        // Replace existing pending entry for the same hostname/agentUrl
        $pending = array_values(array_filter(
            $pending,
            fn (array $p): bool => strtolower(trim((string) ($p['hostname'] ?? ''))) !== $normHost
        ));

        $reqId = 'enr-' . bin2hex(random_bytes(5));
        $pending[] = [
            'id' => $reqId,
            'hostname' => $validated['hostname'],
            'agent_url' => rtrim($validated['agentUrl'], '/'),
            'agent_token_enc' => encrypt($validated['agentToken']),
            'remote_ip' => (string) ($validated['remoteIp'] ?? $request->ip() ?? ''),
            'os' => (string) ($validated['os'] ?? 'linux'),
            'arch' => (string) ($validated['arch'] ?? 'amd64'),
            'crowdsec_version' => (string) ($validated['crowdsecVersion'] ?? ''),
            'agent_version' => (string) ($validated['agentVersion'] ?? 'agent-latest'),
            'requested_at' => gmdate('Y-m-d H:i:s'),
        ];

        $cfg['enrollment_tokens'] = $validTokens;
        $cfg['pending_enrollments'] = $pending;
        $svc->config_json = $cfg;
        $svc->save();

        return response()->json([
            'status' => 'pending_approval',
            'id' => $reqId,
            'hostname' => $validated['hostname'],
        ], 202);
    }
}
