<?php

namespace RivoCP\Dns\Drivers;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Observers\DnsRecordObserver;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RivoCP\Dns\Contracts\DnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

/**
 * Full Optional Cloudflare DNS v4 API Driver.
 * Supports API Token verification, remote zone discovery, full idempotent zone import/pull into RivoCP,
 * single-record upsert/delete two-way sync, orange-cloud `proxied` toggle, and modern record types (SVCB/HTTPS/CAA/TLSA).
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
     * Alias for listRemoteZones().
     *
     * @return array<int, array{id: string, name: string, status: string, name_servers: array<int, string>}>
     */
    public function listZones(DnsProvider $provider): array
    {
        return $this->listRemoteZones($provider);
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
     * Push a single local `dns_rr` record to Cloudflare (create or update; deletes remotely if inactive).
     *
     * @return array{ok: bool, remote_id: ?string, error: ?string}
     */
    public function upsertRecord(
        DnsProvider $provider,
        DnsZone $zone,
        DnsZoneBinding $binding,
        DnsRecord $record,
        ?bool $proxiedOverride = null
    ): array {
        $type = strtoupper((string) $record->type);
        if (! in_array($type, $this->supportedRecordTypes(), true)) {
            return ['ok' => true, 'remote_id' => null, 'error' => null];
        }

        if (strtoupper((string) $record->active) !== 'Y') {
            return $this->deleteRecord($provider, $binding, $record);
        }

        $cfZoneId = (string) $binding->external_zone_id;
        $origin = rtrim((string) $zone->origin, '.');

        $meta = DB::table('rivo_dns_record_meta')
            ->where('record_id', $record->id)
            ->where('provider_id', $provider->id)
            ->first();

        $fqdn = $this->toFqdn((string) $record->name, $origin);
        $canProxy = in_array($type, ['A', 'AAAA', 'CNAME'], true);
        $proxied = $proxiedOverride !== null
            ? $proxiedOverride
            : ($meta ? ($meta->proxied === 'y') : ($binding->proxied_default === 'y'));

        $payload = [
            'type' => $type,
            'name' => $fqdn,
            'content' => $type === 'TXT' ? (string) $record->data : rtrim((string) $record->data, '.'),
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
            $binding->last_synced_at = now()->format('Y-m-d H:i:s');
            $binding->last_error = null;
            $binding->save();

            return ['ok' => true, 'remote_id' => $remoteId, 'error' => null];
        }

        $err = "{$type} {$fqdn}: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
        $binding->last_error = $err;
        $binding->save();

        return ['ok' => false, 'remote_id' => null, 'error' => $err];
    }

    /**
     * Delete a local `dns_rr` record from Cloudflare if it has a mapped `external_record_id`.
     *
     * @return array{ok: bool, remote_id: ?string, error: ?string}
     */
    public function deleteRecord(DnsProvider $provider, DnsZoneBinding $binding, DnsRecord $record): array
    {
        $meta = DB::table('rivo_dns_record_meta')
            ->where('record_id', $record->id)
            ->where('provider_id', $provider->id)
            ->first();

        if (! $meta || empty($meta->external_record_id)) {
            return ['ok' => true, 'remote_id' => null, 'error' => null];
        }

        $cfZoneId = (string) $binding->external_zone_id;
        $remoteId = (string) $meta->external_record_id;
        $resp = $this->client($provider)->delete("/zones/{$cfZoneId}/dns_records/{$remoteId}");

        DB::table('rivo_dns_record_meta')
            ->where('record_id', $record->id)
            ->where('provider_id', $provider->id)
            ->delete();

        if ($resp->successful() || $resp->status() === 404) {
            $binding->last_synced_at = now()->format('Y-m-d H:i:s');
            $binding->last_error = null;
            $binding->save();

            return ['ok' => true, 'remote_id' => $remoteId, 'error' => null];
        }

        $err = 'Delete ' . $remoteId . ': ' . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
        $binding->last_error = $err;
        $binding->save();

        return ['ok' => false, 'remote_id' => $remoteId, 'error' => $err];
    }

    /**
     * Push all active local `dns_rr` records of a zone to Cloudflare.
     *
     * @return array{synced: int, errors: array<int, string>}
     */
    public function syncZone(DnsProvider $provider, DnsZone $zone, DnsZoneBinding $binding): array
    {
        $synced = 0;
        $errors = [];

        $records = $zone->records()->where('active', 'Y')->get();

        foreach ($records as $record) {
            $type = strtoupper((string) $record->type);
            if (! in_array($type, $this->supportedRecordTypes(), true)) {
                continue;
            }

            $res = $this->upsertRecord($provider, $zone, $binding, $record);
            if ($res['ok']) {
                $synced++;
            } elseif ($res['error']) {
                $errors[] = $res['error'];
            }
        }

        $binding->last_synced_at = now()->format('Y-m-d H:i:s');
        $binding->last_error = empty($errors) ? null : implode('; ', $errors);
        $binding->save();

        return ['synced' => $synced, 'errors' => $errors];
    }

    /**
     * Pull (idempotently import & refresh) ALL DNS records from Cloudflare into local `dns_rr`.
     * Never triggers echo-pushes back to Cloudflare.
     *
     * @return array{imported: int, updated: int, removed: int, total: int, errors: array<int, string>}
     */
    public function pullZoneRecords(DnsProvider $provider, DnsZone $zone, DnsZoneBinding $binding): array
    {
        $cfZoneId = (string) $binding->external_zone_id;
        $origin = rtrim((string) $zone->origin, '.');
        $serverId = (int) ($zone->server_id ?: 1);

        $remoteRecords = [];
        $page = 1;
        $totalPages = 1;
        $errors = [];

        do {
            $queryParams = ['per_page' => 100];
            if ($page > 1) {
                $queryParams['page'] = $page;
            }
            $resp = $this->client($provider)->get("/zones/{$cfZoneId}/dns_records", $queryParams);

            if (! $resp->successful() || ! (bool) $resp->json('success')) {
                $errors[] = (string) ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
                break;
            }

            foreach ((array) $resp->json('result', []) as $row) {
                $remoteRecords[] = $row;
            }

            $totalPages = max(1, (int) ($resp->json('result_info.total_pages') ?? 1));
            $page++;
        } while ($page <= $totalPages && $page <= 20);

        if ($errors !== []) {
            $binding->last_error = implode('; ', $errors);
            $binding->save();

            return ['imported' => 0, 'updated' => 0, 'removed' => 0, 'total' => 0, 'errors' => $errors];
        }

        $imported = 0;
        $updated = 0;
        $removed = 0;
        $seenRemoteIds = [];

        DnsRecordObserver::withoutCloudflareSync(function () use (
            $remoteRecords,
            $provider,
            $zone,
            $origin,
            $serverId,
            &$imported,
            &$updated,
            &$removed,
            &$seenRemoteIds
        ): void {
            foreach ($remoteRecords as $r) {
                $type = strtoupper((string) ($r['type'] ?? ''));
                if (! in_array($type, $this->supportedRecordTypes(), true)) {
                    continue;
                }

                $remoteId = (string) ($r['id'] ?? '');
                if ($remoteId !== '') {
                    $seenRemoteIds[] = $remoteId;
                }

                $nameFqdn = rtrim((string) ($r['name'] ?? $origin), '.') . '.';
                $content = (string) ($r['content'] ?? '');
                $aux = (int) ($r['priority'] ?? 0);
                $ttl = (int) (($r['ttl'] ?? 3600) === 1 ? 300 : ($r['ttl'] ?? 3600));
                $proxied = ! empty($r['proxied']) ? 'y' : 'n';

                $existing = null;
                if ($remoteId !== '') {
                    $meta = DB::table('rivo_dns_record_meta')
                        ->where('provider_id', $provider->id)
                        ->where('external_record_id', $remoteId)
                        ->first();
                    if ($meta) {
                        $existing = DnsRecord::withoutGlobalScopes()->find($meta->record_id);
                    }
                }

                if (! $existing) {
                    $existing = DnsRecord::withoutGlobalScopes()
                        ->where('zone', $zone->id)
                        ->where('type', $type)
                        ->where('name', $nameFqdn)
                        ->where('data', $content)
                        ->first();
                }

                if ($existing) {
                    $existing->fill([
                        'name' => $nameFqdn,
                        'type' => $type,
                        'data' => $content,
                        'aux' => $aux,
                        'ttl' => $ttl,
                        'active' => 'Y',
                    ]);
                    $existing->save();
                    $recordId = (int) $existing->id;
                    $updated++;
                } else {
                    $created = DnsRecord::create([
                        'server_id' => $serverId,
                        'zone' => $zone->id,
                        'name' => $nameFqdn,
                        'type' => $type,
                        'data' => $content,
                        'aux' => $aux,
                        'ttl' => $ttl,
                        'active' => 'Y',
                    ]);
                    $recordId = (int) $created->id;
                    $imported++;
                }

                if ($remoteId !== '') {
                    DB::table('rivo_dns_record_meta')->updateOrInsert(
                        ['record_id' => $recordId, 'provider_id' => $provider->id],
                        [
                            'external_record_id' => $remoteId,
                            'proxied' => $proxied,
                        ]
                    );
                }
            }

            // Remove stale previously-synced records that no longer exist in Cloudflare
            $zoneRecordIds = DnsRecord::withoutGlobalScopes()->where('zone', $zone->id)->pluck('id')->all();
            if ($zoneRecordIds !== []) {
                $staleMetas = DB::table('rivo_dns_record_meta')
                    ->where('provider_id', $provider->id)
                    ->whereIn('record_id', $zoneRecordIds)
                    ->whereNotNull('external_record_id')
                    ->where('external_record_id', '!=', '')
                    ->when($seenRemoteIds !== [], fn ($q) => $q->whereNotIn('external_record_id', $seenRemoteIds))
                    ->get();

                foreach ($staleMetas as $stale) {
                    DnsRecord::withoutGlobalScopes()->where('id', $stale->record_id)->delete();
                    DB::table('rivo_dns_record_meta')->where('id', $stale->id)->delete();
                    $removed++;
                }
            }
        });

        $binding->last_synced_at = now()->format('Y-m-d H:i:s');
        $binding->last_error = null;
        $binding->save();

        return [
            'imported' => $imported,
            'updated' => $updated,
            'removed' => $removed,
            'total' => $imported + $updated,
            'errors' => [],
        ];
    }

    /**
     * Idempotently import a Cloudflare zone and all its DNS records into local `dns_soa` + `dns_rr`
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

        $zone = DnsZone::withoutGlobalScopes()->firstOrCreate(
            ['origin' => $domain . '.'],
            [
                'server_id' => $serverId,
                'ns' => rtrim($ns, '.') . '.',
                'mbox' => 'dns.' . $domain . '.',
                'active' => 'Y',
            ]
        );

        $binding = DnsZoneBinding::withoutGlobalScopes()->updateOrCreate(
            ['zone_id' => $zone->id, 'provider_id' => $provider->id],
            [
                'external_zone_id' => $cfZoneId,
                'sync_mode' => 'bidirectional',
                'proxied_default' => $provider->default_proxied ?: 'n',
                'last_synced_at' => now()->format('Y-m-d H:i:s'),
            ]
        );

        $pull = $this->pullZoneRecords($provider, $zone, $binding);

        return [
            'zone' => $zone->fresh(),
            'binding' => $binding->fresh(),
            'imported_records' => $pull['total'],
        ];
    }

    /**
     * Collect all domains actually created/managed on this RivoCP server (websites, mail domains, existing DNS zones).
     *
     * @return array<int, string> Lowercase domain names without trailing dot
     */
    public function managedServerDomains(): array
    {
        $domains = [];

        if (\Illuminate\Support\Facades\Schema::hasTable('web_domain')) {
            foreach (DB::table('web_domain')->pluck('domain') as $d) {
                $clean = strtolower(rtrim(trim((string) $d), '.'));
                if ($clean !== '') {
                    $domains[] = $clean;
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('mail_domain')) {
            foreach (DB::table('mail_domain')->pluck('domain') as $d) {
                $clean = strtolower(rtrim(trim((string) $d), '.'));
                if ($clean !== '') {
                    $domains[] = $clean;
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('dns_soa')) {
            foreach (DB::table('dns_soa')->pluck('origin') as $d) {
                $clean = strtolower(rtrim(trim((string) $d), '.'));
                if ($clean !== '') {
                    $domains[] = $clean;
                }
            }
        }

        return array_values(array_unique($domains));
    }

    /**
     * Import or refresh ONLY Cloudflare zones that correspond to domains managed on this RivoCP server
     * (from `web_domain`, `mail_domain`, or existing `dns_soa` zones).
     *
     * @param  array<int, string>|null  $allowedDomains  Optional explicit allowlist; defaults to managedServerDomains().
     * @return array{zones: int, records: int, zone_names: array<int, string>, skipped: int}
     */
    public function importManagedZones(DnsProvider $provider, int $serverId = 1, ?array $allowedDomains = null): array
    {
        $managed = $allowedDomains !== null
            ? array_values(array_unique(array_map(fn (string $d): string => strtolower(rtrim(trim($d), '.')), $allowedDomains)))
            : $this->managedServerDomains();

        $remoteZones = $this->listRemoteZones($provider);
        $zonesCount = 0;
        $recordsCount = 0;
        $skipped = 0;
        $names = [];

        foreach ($remoteZones as $rz) {
            $cfName = strtolower(rtrim(trim((string) ($rz['name'] ?? '')), '.'));
            if (empty($rz['id']) || $cfName === '') {
                continue;
            }

            $isManaged = false;
            foreach ($managed as $m) {
                if ($m === $cfName || str_ends_with($m, '.' . $cfName)) {
                    $isManaged = true;
                    break;
                }
            }

            if (! $isManaged) {
                $skipped++;
                continue;
            }

            $res = $this->importZone($provider, $rz['id'], $serverId);
            $zonesCount++;
            $recordsCount += $res['imported_records'];
            $names[] = $cfName;
        }

        return [
            'zones' => $zonesCount,
            'records' => $recordsCount,
            'zone_names' => $names,
            'skipped' => $skipped,
        ];
    }

    /**
     * Backwards-compatible alias that strictly imports managed server domains only.
     *
     * @return array{zones: int, records: int, zone_names: array<int, string>, skipped: int}
     */
    public function importAllZones(DnsProvider $provider, int $serverId = 1): array
    {
        return $this->importManagedZones($provider, $serverId);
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
