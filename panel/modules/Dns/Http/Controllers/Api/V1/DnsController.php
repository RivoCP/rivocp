<?php

namespace RivoCP\Dns\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\IspconfigUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Drivers\LocalDatalogDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

class DnsController extends Controller
{
    /**
     * List authoritative DNS zones across dns_server nodes.
     */
    public function zones(): JsonResponse
    {
        $zones = DnsZone::query()
            ->orderBy('origin')
            ->get(['id', 'server_id', 'origin', 'ns', 'mbox', 'serial', 'ttl', 'active']);

        return response()->json(['data' => $zones]);
    }

    /**
     * Create an authoritative DNS zone on a target dns_server node.
     */
    public function storeZone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'origin' => ['required', 'string', 'max:255'],
            'ns' => ['required', 'string', 'max:255'],
            'mbox' => ['required', 'string', 'max:255'],
            'ttl' => ['sometimes', 'integer', 'min:60'],
            'active' => ['sometimes', 'string', 'in:Y,N'],
        ]);

        $zone = DnsZone::create($validated);

        return response()->json(['data' => $zone], 201);
    }

    /**
     * Delete a DNS zone.
     */
    public function destroyZone(int $zoneId): JsonResponse
    {
        DnsZone::query()->where('id', $zoneId)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List DNS resource records for a zone.
     */
    public function records(int $zoneId): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();
        $records = $zone->records()->orderBy('type')->orderBy('name')->get();

        return response()->json(['data' => $records]);
    }

    /**
     * Add a DNS record (automatically increments parent zone SOA serial).
     */
    public function storeRecord(Request $request, int $zoneId): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:A,AAAA,CNAME,MX,TXT,NS,SRV,CAA,PTR,TLSA,SSHFP,HTTPS,SVCB'],
            'data' => ['required', 'string', 'max:1024'],
            'aux' => ['sometimes', 'integer', 'min:0'],
            'ttl' => ['sometimes', 'integer', 'min:60'],
            'active' => ['sometimes', 'string', 'in:Y,N'],
        ]);

        $validated['zone'] = $zone->id;
        $validated['server_id'] = $zone->server_id;
        $validated['active'] = $validated['active'] ?? 'Y';

        $record = DnsRecord::create($validated);

        return response()->json(['data' => $record], 201);
    }

    /**
     * Delete a DNS record.
     */
    public function destroyRecord(int $id): JsonResponse
    {
        DnsRecord::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * List configured DNS providers (BIND9, PowerDNS, optional Cloudflare). Admin only.
     */
    public function providers(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        return response()->json([
            'data' => DnsProvider::query()->orderBy('id')->get(),
        ]);
    }

    /**
     * Register a DNS provider (e.g. optional Cloudflare API Token — encrypted at rest). Admin only.
     */
    public function storeProvider(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'driver' => ['required', 'string', 'in:bind9,powerdns,cloudflare'],
            'api_token' => ['sometimes', 'nullable', 'string', 'max:512'],
            'account_id' => ['sometimes', 'nullable', 'string', 'max:128'],
            'endpoint_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'default_proxied' => ['sometimes', 'string', 'in:y,n'],
            'active' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $provider = new DnsProvider([
            'name' => $validated['name'],
            'driver' => $validated['driver'],
            'account_id' => $validated['account_id'] ?? null,
            'endpoint_url' => $validated['endpoint_url'] ?? null,
            'default_proxied' => $validated['default_proxied'] ?? 'n',
            'active' => $validated['active'] ?? 'y',
        ]);
        if (! empty($validated['api_token'])) {
            $provider->setPlainToken($validated['api_token']);
        }
        $provider->save();

        return response()->json(['data' => $provider], 201);
    }

    /**
     * Verify DNS provider credentials (e.g. Cloudflare API Token). Admin only.
     */
    public function verifyProvider(Request $request, int $id): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $provider = DnsProvider::query()->where('id', $id)->firstOrFail();
        $driver = $provider->driver === 'cloudflare'
            ? app(CloudflareDnsDriver::class)
            : new LocalDatalogDnsDriver((string) $provider->driver);

        return response()->json(['data' => $driver->verify($provider)]);
    }

    /**
     * List remote zones on a Cloudflare DNS provider. Admin only.
     */
    public function remoteZones(Request $request, int $id, CloudflareDnsDriver $cf): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $provider = DnsProvider::query()->where('id', $id)->where('driver', 'cloudflare')->firstOrFail();

        return response()->json(['data' => $cf->listRemoteZones($provider)]);
    }

    /**
     * Bind a local DNS zone to a Cloudflare Zone ID.
     */
    public function bindCloudflareZone(Request $request, int $zoneId): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();

        $validated = $request->validate([
            'provider_id' => ['required', 'integer', 'min:1'],
            'external_zone_id' => ['required', 'string', 'max:128'],
            'sync_mode' => ['sometimes', 'string', 'in:push,pull,bidirectional'],
            'proxied_default' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $binding = DnsZoneBinding::query()->updateOrCreate(
            ['zone_id' => $zone->id, 'provider_id' => $validated['provider_id']],
            [
                'external_zone_id' => $validated['external_zone_id'],
                'sync_mode' => $validated['sync_mode'] ?? 'push',
                'proxied_default' => $validated['proxied_default'] ?? 'n',
            ]
        );

        return response()->json(['data' => $binding], 201);
    }

    /**
     * Push all active records of a bound DNS zone to Cloudflare.
     */
    public function syncCloudflareZone(int $zoneId, CloudflareDnsDriver $cf): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();
        $binding = DnsZoneBinding::query()->where('zone_id', $zone->id)->firstOrFail();
        $provider = DnsProvider::query()->where('id', $binding->provider_id)->where('driver', 'cloudflare')->firstOrFail();

        $result = $cf->syncZone($provider, $zone, $binding);

        return response()->json(['data' => $result]);
    }

    /**
     * Import an existing Cloudflare zone and all its records into RivoCP.
     */
    public function importCloudflareZone(Request $request, int $providerId, CloudflareDnsDriver $cf): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $provider = DnsProvider::query()->where('id', $providerId)->where('driver', 'cloudflare')->firstOrFail();

        $validated = $request->validate([
            'external_zone_id' => ['required', 'string', 'max:128'],
            'server_id' => ['sometimes', 'integer', 'min:1'],
        ]);

        $imported = $cf->importZone($provider, $validated['external_zone_id'], (int) ($validated['server_id'] ?? 1));

        return response()->json(['data' => $imported], 201);
    }
}
