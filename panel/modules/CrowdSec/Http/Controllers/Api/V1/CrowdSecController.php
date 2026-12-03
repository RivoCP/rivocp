<?php

namespace RivoCP\CrowdSec\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IspconfigUser;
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
        /** @var IspconfigUser $user */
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
}
