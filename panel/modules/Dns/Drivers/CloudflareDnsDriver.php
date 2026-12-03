<?php

namespace RivoCP\Dns\Drivers;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RivoCP\Dns\Contracts\DnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

/**
 * Full Optional Cloudflare DNS v4 API Driver.
 * Supports API Token verification, remote zone discovery, full zone import into RivoCP,
 * bidirectional/push record synchronization, orange-cloud `proxied` toggle, and modern record types (SVCB/HTTPS/CAA/TLSA).
 */
class CloudflareDnsDriver implements DnsDriver
{
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    public function name(): string
    {
        return 'cloudflare';
    }

    public function supportedRecordTypes(): array
    {
        return ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA', 'PTR', 'TLSA', 'SSHFP', 'HTTPS', 'SVCB'];
    }

    private function client(DnsProvider $provider): PendingRequest
    {
        $base = rtrim($provider->endpoint_url ?: self::API_BASE, '/');

        return Http::baseUrl($base)
            ->withToken($provider->decryptedToken())
            ->acceptJson()
            ->timeout(15);
    }

    public function verify(DnsProvider $provider): array
    {
        $token = $provider->decryptedToken();
        if ($token === '') {
            return ['ok' => false, 'message' => 'Missing Cloudflare API token'];
        }

        $resp = $this->client($provider)->get('/user/tokens/verify');
        if ($resp->successful() && (bool) $resp->json('success')) {
            return [
                'ok' => true,
                'message' => 'Cloudflare API token valid (status: ' . ($resp->json('result.status') ?? 'active') . ')',
            ];
        }

        return [
            'ok' => false,
            'message' => (string) ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status()),
        ];
    }

    /**
     * List all zones accessible by this Cloudflare API token.
     *
     * @return array<int, array{id: string, name: string, status: string, name_servers: array<int, string>}>
     */
    public function listRemoteZones(DnsProvider $provider): array
    {
        $resp = $this->client($provider)->get('/zones', ['per_page' => 50]);
        if (! $resp->successful() || ! $resp->json('success')) {
            return [];
        }

        $zones = [];
        foreach ((array) $resp->json('result', []) as $z) {
            $zones[] = [
                'id' => (string) ($z['id'] ?? ''),
                'name' => (string) ($z['name'] ?? ''),
                'status' => (string) ($z['status'] ?? 'unknown'),
                'name_servers' => (array) ($z['name_servers'] ?? []),
            ];
        }

        return $zones;
    }

    /**
     * Push all active local `dns_rr` records of a zone to Cloudflare.
     *
     * @return array{synced: int, errors: array<int, string>}
     */
    public function syncZone(DnsProvider $provider, DnsZone $zone, DnsZoneBinding $binding): array
    {
        $cfZoneId = $binding->external_zone_id;
        $origin = rtrim((string) $zone->origin, '.');
        $synced = 0;
        $errors = [];

        $records = $zone->records()->where('active', 'Y')->get();

        foreach ($records as $record) {
            $type = strtoupper((string) $record->type);
            if (! in_array($type, $this->supportedRecordTypes(), true)) {
                continue;
            }

            $meta = DB::table('rivo_dns_record_meta')
                ->where('record_id', $record->id)
                ->where('provider_id', $provider->id)
                ->first();

            $fqdn = $this->toFqdn((string) $record->name, $origin);
            $proxied = $meta ? ($meta->proxied === 'y') : ($binding->proxied_default === 'y');
            $canProxy = in_array($type, ['A', 'AAAA', 'CNAME'], true);

            $payload = [
                'type' => $type,
                'name' => $fqdn,
                'content' => rtrim((string) $record->data, '.'),
                'ttl' => ($canProxy && $proxied) ? 1 : max(60, (int) ($record->ttl ?: 3600)),
                'proxied' => $canProxy && $proxied,
            ];

            if ($type === 'MX') {
                $payload['priority'] = (int) ($record->aux ?? 10);
            }

            if ($meta && ! empty($meta->external_record_id)) {
                $resp = $this->client($provider)->put("/zones/{$cfZoneId}/dns_records/{$meta->external_record_id}", $payload);
            } else {
                $resp = $this->client($provider)->post("/zones/{$cfZoneId}/dns_records", $payload);
            }

            if ($resp->successful() && (bool) $resp->json('success')) {
                $remoteId = (string) ($resp->json('result.id') ?? '');
                DB::table('rivo_dns_record_meta')->updateOrInsert(
                    ['record_id' => $record->id, 'provider_id' => $provider->id],
                    [
                        'external_record_id' => $remoteId,
                        'proxied' => ($canProxy && $proxied) ? 'y' : 'n',
                    ]
                );
                $synced++;
            } else {
                $errors[] = "{$type} {$fqdn}: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
            }
        }

        $binding->last_synced_at = now()->format('Y-m-d H:i:s');
        $binding->last_error = empty($errors) ? null : implode('; ', $errors);
        $binding->save();

        return ['synced' => $synced, 'errors' => $errors];
    }

    /**
     * Import a Cloudflare zone and all its DNS records into local `dns_soa` + `dns_rr`
     * and bind them to the Cloudflare provider.
     *
     * @return array{zone: DnsZone, binding: DnsZoneBinding, imported_records: int}
     */
    public function importZone(DnsProvider $provider, string $cfZoneId, int $serverId = 1): array
    {
        $zoneResp = $this->client($provider)->get("/zones/{$cfZoneId}");
        $zoneData = (array) $zoneResp->json('result', []);
        $domain = rtrim((string) ($zoneData['name'] ?? ''), '.');
        $ns = (string) ($zoneData['name_servers'][0] ?? 'ns1.cloudflare.com');

        $zone = DnsZone::create([
            'server_id' => $serverId,
            'origin' => $domain . '.',
            'ns' => rtrim($ns, '.') . '.',
            'mbox' => 'dns.' . $domain . '.',
            'active' => 'Y',
        ]);

        $binding = DnsZoneBinding::create([
            'zone_id' => $zone->id,
            'provider_id' => $provider->id,
            'external_zone_id' => $cfZoneId,
            'sync_mode' => 'bidirectional',
            'proxied_default' => $provider->default_proxied ?: 'n',
            'last_synced_at' => now()->format('Y-m-d H:i:s'),
        ]);

        $recResp = $this->client($provider)->get("/zones/{$cfZoneId}/dns_records", ['per_page' => 100]);
        $imported = 0;

        foreach ((array) $recResp->json('result', []) as $r) {
            $type = strtoupper((string) ($r['type'] ?? ''));
            if (! in_array($type, $this->supportedRecordTypes(), true)) {
                continue;
            }

            $record = DnsRecord::create([
                'server_id' => $serverId,
                'zone' => $zone->id,
                'name' => rtrim((string) ($r['name'] ?? $domain), '.') . '.',
                'type' => $type,
                'data' => (string) ($r['content'] ?? ''),
                'aux' => (int) ($r['priority'] ?? 0),
                'ttl' => (int) (($r['ttl'] ?? 3600) === 1 ? 300 : ($r['ttl'] ?? 3600)),
                'active' => 'Y',
            ]);

            DB::table('rivo_dns_record_meta')->updateOrInsert(
                ['record_id' => $record->id, 'provider_id' => $provider->id],
                [
                    'external_record_id' => (string) ($r['id'] ?? ''),
                    'proxied' => ! empty($r['proxied']) ? 'y' : 'n',
                ]
            );
            $imported++;
        }

        return [
            'zone' => $zone->fresh(),
            'binding' => $binding,
            'imported_records' => $imported,
        ];
    }

    private function toFqdn(string $name, string $origin): string
    {
        $clean = rtrim(trim($name), '.');
        if ($clean === '' || $clean === '@') {
            return $origin;
        }
        if (str_ends_with($clean, '.' . $origin) || $clean === $origin) {
            return $clean;
        }

        return $clean . '.' . $origin;
    }
}
