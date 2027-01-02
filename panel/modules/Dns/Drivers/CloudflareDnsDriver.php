<?php

namespace RivoCP\Dns\Drivers;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Observers\DnsRecordObserver;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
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

        if ($type === 'TLSA') {
            $parts = preg_split('/\s+/', trim((string) $record->data)) ?: [];
            if (count($parts) >= 4) {
                unset($payload['content']);
                $payload['data'] = [
                    'usage' => (int) $parts[0],
                    'selector' => (int) $parts[1],
                    'matching_type' => (int) $parts[2],
                    'certificate' => strtolower((string) $parts[3]),
                ];
            }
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
            // Pulling remote Cloudflare records into the local mirror must NOT flood sys_datalog
            // with hundreds of local BIND9 dns_rr/dns_soa jobs.
            DnsRecord::withoutEvents(function () use (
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

        $zone = DnsZone::withoutEvents(fn () => DnsZone::withoutGlobalScopes()->firstOrCreate(
            ['origin' => $domain . '.'],
            [
                'server_id' => $serverId,
                'ns' => rtrim($ns, '.') . '.',
                'mbox' => 'dns.' . $domain . '.',
                'active' => 'Y',
            ]
        ));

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

    /**
     * Audit apex (@) and www DNS records in Cloudflare for the selected domains
     * against the target RivoCP server's public IPv4 (and optional IPv6) address.
     *
     * @param  array<int, string>  $domains
     * @return array<string, array{
     *     domain: string,
     *     zone_id: string,
     *     ok: bool,
     *     has_errors: bool,
     *     has_proxy_warnings: bool,
     *     issues: array<int, array{severity: string, code: string, host: string, message: string}>
     * }>
     */
    public function auditWebDnsForDomains(
        DnsProvider $provider,
        array $domains,
        string $expectedIpv4,
        ?string $expectedIpv6 = null,
        bool $checkSslProxy = true
    ): array {
        $cleanDomains = array_values(array_unique(array_filter(array_map(
            static fn ($d): string => strtolower(rtrim(trim((string) $d), '.')),
            $domains
        ))));
        if ($cleanDomains === []) {
            return [];
        }

        $zoneMap = $this->cachedZoneIdMap($provider);
        $expectedIpv4 = trim($expectedIpv4);
        $expectedIpv6 = $expectedIpv6 !== null ? trim($expectedIpv6) : '';
        $results = [];

        foreach ($cleanDomains as $domain) {
            $zoneId = $zoneMap[$domain] ?? '';
            if ($zoneId === '') {
                $results[$domain] = [
                    'domain' => $domain,
                    'zone_id' => '',
                    'ok' => false,
                    'has_errors' => true,
                    'has_proxy_warnings' => false,
                    'issues' => [[
                        'severity' => 'error',
                        'code' => 'zone_not_found',
                        'host' => $domain,
                        'message' => 'Cloudflare zone not found for this domain.',
                    ]],
                ];
                continue;
            }

            $records = $this->cachedWebRecordsForZone($provider, $zoneId, $domain);
            $apexA = [];
            $apexAAAA = [];
            $apexCname = [];
            $wwwA = [];
            $wwwAAAA = [];
            $wwwCname = [];

            foreach ($records as $rec) {
                $name = strtolower(rtrim((string) ($rec['name'] ?? ''), '.'));
                $type = strtoupper((string) ($rec['type'] ?? ''));
                if ($name === $domain) {
                    if ($type === 'A') {
                        $apexA[] = $rec;
                    } elseif ($type === 'AAAA') {
                        $apexAAAA[] = $rec;
                    } elseif ($type === 'CNAME') {
                        $apexCname[] = $rec;
                    }
                } elseif ($name === 'www.' . $domain) {
                    if ($type === 'A') {
                        $wwwA[] = $rec;
                    } elseif ($type === 'AAAA') {
                        $wwwAAAA[] = $rec;
                    } elseif ($type === 'CNAME') {
                        $wwwCname[] = $rec;
                    }
                }
            }

            $issues = [];
            $hasErrors = false;
            $hasProxyWarnings = false;

            // 1. Apex (@) IPv4 check
            if ($expectedIpv4 !== '') {
                if ($apexA === [] && $apexCname === []) {
                    $hasErrors = true;
                    $issues[] = [
                        'severity' => 'error',
                        'code' => 'missing_apex_a',
                        'host' => '@',
                        'message' => "@: Kein A-Record vorhanden (erwartet {$expectedIpv4})",
                    ];
                } else {
                    foreach ($apexA as $rec) {
                        $ip = trim((string) ($rec['content'] ?? ''));
                        if ($ip !== $expectedIpv4) {
                            $hasErrors = true;
                            $issues[] = [
                                'severity' => 'error',
                                'code' => 'wrong_apex_ip',
                                'host' => '@',
                                'message' => "@: A-Record zeigt auf {$ip} statt {$expectedIpv4}",
                            ];
                        }
                        if ($checkSslProxy && ! empty($rec['proxied'])) {
                            $hasProxyWarnings = true;
                            $issues[] = [
                                'severity' => 'warning',
                                'code' => 'proxied_apex',
                                'host' => '@',
                                'message' => '@: Cloudflare Proxy (Orange Cloud) aktiv — kann Let\'s Encrypt HTTP-01 blockieren',
                            ];
                        }
                    }
                    foreach ($apexCname as $rec) {
                        $target = rtrim((string) ($rec['content'] ?? ''), '.');
                        $hasErrors = true;
                        $issues[] = [
                            'severity' => 'error',
                            'code' => 'wrong_apex_cname',
                            'host' => '@',
                            'message' => "@: CNAME zeigt auf {$target} statt A-Record {$expectedIpv4}",
                        ];
                    }
                }
            }

            // 2. Apex (@) IPv6 check
            foreach ($apexAAAA as $rec) {
                $ip6 = trim((string) ($rec['content'] ?? ''));
                if ($expectedIpv6 === '' || ! $this->sameIpv6($ip6, $expectedIpv6)) {
                    $hasErrors = true;
                    $issues[] = [
                        'severity' => 'error',
                        'code' => 'wrong_apex_aaaa',
                        'host' => '@',
                        'message' => $expectedIpv6 !== ''
                            ? "@: AAAA-Record zeigt auf {$ip6} statt {$expectedIpv6}"
                            : "@: Fremder AAAA-Record ({$ip6}) vorhanden",
                    ];
                } elseif ($checkSslProxy && ! empty($rec['proxied'])) {
                    $hasProxyWarnings = true;
                    $issues[] = [
                        'severity' => 'warning',
                        'code' => 'proxied_apex_aaaa',
                        'host' => '@',
                        'message' => '@ (IPv6): Cloudflare Proxy (Orange Cloud) aktiv',
                    ];
                }
            }

            // 3. www check
            if ($expectedIpv4 !== '') {
                if ($wwwA === [] && $wwwCname === []) {
                    $hasErrors = true;
                    $issues[] = [
                        'severity' => 'error',
                        'code' => 'missing_www',
                        'host' => 'www',
                        'message' => "www: Kein A/CNAME-Record vorhanden (erwartet {$expectedIpv4})",
                    ];
                } else {
                    foreach ($wwwA as $rec) {
                        $ip = trim((string) ($rec['content'] ?? ''));
                        if ($ip !== $expectedIpv4) {
                            $hasErrors = true;
                            $issues[] = [
                                'severity' => 'error',
                                'code' => 'wrong_www_ip',
                                'host' => 'www',
                                'message' => "www: A-Record zeigt auf {$ip} statt {$expectedIpv4}",
                            ];
                        }
                        if ($checkSslProxy && ! empty($rec['proxied'])) {
                            $hasProxyWarnings = true;
                            $issues[] = [
                                'severity' => 'warning',
                                'code' => 'proxied_www',
                                'host' => 'www',
                                'message' => 'www: Cloudflare Proxy (Orange Cloud) aktiv — kann Let\'s Encrypt HTTP-01 blockieren',
                            ];
                        }
                    }
                    foreach ($wwwCname as $rec) {
                        $target = strtolower(rtrim((string) ($rec['content'] ?? ''), '.'));
                        if ($target !== $domain) {
                            $hasErrors = true;
                            $issues[] = [
                                'severity' => 'error',
                                'code' => 'wrong_www_cname',
                                'host' => 'www',
                                'message' => "www: CNAME zeigt auf {$target} statt {$domain}",
                            ];
                        }
                        if ($checkSslProxy && ! empty($rec['proxied'])) {
                            $hasProxyWarnings = true;
                            $issues[] = [
                                'severity' => 'warning',
                                'code' => 'proxied_www_cname',
                                'host' => 'www',
                                'message' => 'www (CNAME): Cloudflare Proxy (Orange Cloud) aktiv',
                            ];
                        }
                    }
                }
            }

            // 4. www IPv6 check
            foreach ($wwwAAAA as $rec) {
                $ip6 = trim((string) ($rec['content'] ?? ''));
                if ($expectedIpv6 === '' || ! $this->sameIpv6($ip6, $expectedIpv6)) {
                    $hasErrors = true;
                    $issues[] = [
                        'severity' => 'error',
                        'code' => 'wrong_www_aaaa',
                        'host' => 'www',
                        'message' => $expectedIpv6 !== ''
                            ? "www: AAAA-Record zeigt auf {$ip6} statt {$expectedIpv6}"
                            : "www: Fremder AAAA-Record ({$ip6}) vorhanden",
                    ];
                }
            }

            $results[$domain] = [
                'domain' => $domain,
                'zone_id' => $zoneId,
                'ok' => ! $hasErrors && ! $hasProxyWarnings,
                'has_errors' => $hasErrors,
                'has_proxy_warnings' => $hasProxyWarnings,
                'issues' => $issues,
            ];
        }

        return $results;
    }

    /**
     * Automatically fix apex (@) and www DNS records in Cloudflare so they point
     * to the target RivoCP server before website & Let's Encrypt provisioning starts.
     *
     * @param  array<int, string>  $domains
     * @return array{fixed_domains: int, changes: int, errors: array<int, string>}
     */
    public function fixWebDnsForDomains(
        DnsProvider $provider,
        array $domains,
        string $expectedIpv4,
        ?string $expectedIpv6 = null,
        bool $disableProxy = false
    ): array {
        $cleanDomains = array_values(array_unique(array_filter(array_map(
            static fn ($d): string => strtolower(rtrim(trim((string) $d), '.')),
            $domains
        ))));
        $expectedIpv4 = trim($expectedIpv4);
        $expectedIpv6 = $expectedIpv6 !== null ? trim($expectedIpv6) : '';

        if ($cleanDomains === [] || $expectedIpv4 === '') {
            return ['fixed_domains' => 0, 'changes' => 0, 'errors' => []];
        }

        $zoneMap = $this->cachedZoneIdMap($provider, true);
        $fixedDomains = 0;
        $changes = 0;
        $errors = [];

        foreach ($cleanDomains as $domain) {
            $zoneId = $zoneMap[$domain] ?? '';
            if ($zoneId === '') {
                $errors[] = "{$domain}: Cloudflare zone not found";
                continue;
            }

            $records = $this->cachedWebRecordsForZone($provider, $zoneId, $domain, true);
            $domainChanged = false;

            foreach ([$domain, 'www.' . $domain] as $host) {
                $hostA = [];
                $hostAAAA = [];
                $hostCname = [];

                foreach ($records as $rec) {
                    $name = strtolower(rtrim((string) ($rec['name'] ?? ''), '.'));
                    if ($name !== $host) {
                        continue;
                    }
                    $type = strtoupper((string) ($rec['type'] ?? ''));
                    if ($type === 'A') {
                        $hostA[] = $rec;
                    } elseif ($type === 'AAAA') {
                        $hostAAAA[] = $rec;
                    } elseif ($type === 'CNAME') {
                        $hostCname[] = $rec;
                    }
                }

                // For www: if it's a CNAME pointing to another target, replace or update it;
                // if it's a valid CNAME to apex and only proxy needs disabling, update it in place.
                if ($host === 'www.' . $domain && $hostCname !== [] && $hostA === []) {
                    $primaryCname = $hostCname[0];
                    $target = strtolower(rtrim((string) ($primaryCname['content'] ?? ''), '.'));
                    $needsUpdate = ($target !== $domain) || ($disableProxy && ! empty($primaryCname['proxied']));
                    if ($needsUpdate) {
                        $proxied = $disableProxy ? false : (bool) ($primaryCname['proxied'] ?? false);
                        $resp = $this->client($provider)->put("/zones/{$zoneId}/dns_records/{$primaryCname['id']}", [
                            'type' => 'CNAME',
                            'name' => $host,
                            'content' => $domain,
                            'ttl' => $proxied ? 1 : 300,
                            'proxied' => $proxied,
                        ]);
                        if ($resp->successful() && (bool) $resp->json('success')) {
                            $changes++;
                            $domainChanged = true;
                        } else {
                            $errors[] = "{$host} CNAME: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
                        }
                    }
                    continue;
                }

                // Remove conflicting CNAME on apex before creating A record
                if ($host === $domain && $hostCname !== []) {
                    foreach ($hostCname as $cn) {
                        $this->client($provider)->delete("/zones/{$zoneId}/dns_records/{$cn['id']}");
                        $changes++;
                        $domainChanged = true;
                    }
                }

                // Reconcile A records -> single A pointing to $expectedIpv4
                if ($hostA === []) {
                    $resp = $this->client($provider)->post("/zones/{$zoneId}/dns_records", [
                        'type' => 'A',
                        'name' => $host,
                        'content' => $expectedIpv4,
                        'ttl' => 300,
                        'proxied' => false,
                    ]);
                    if ($resp->successful() && (bool) $resp->json('success')) {
                        $changes++;
                        $domainChanged = true;
                    } else {
                        $errors[] = "{$host} A: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
                    }
                } else {
                    $primary = $hostA[0];
                    $ip = trim((string) ($primary['content'] ?? ''));
                    $proxied = $disableProxy ? false : (bool) ($primary['proxied'] ?? false);
                    if ($ip !== $expectedIpv4 || ($disableProxy && ! empty($primary['proxied']))) {
                        $resp = $this->client($provider)->put("/zones/{$zoneId}/dns_records/{$primary['id']}", [
                            'type' => 'A',
                            'name' => $host,
                            'content' => $expectedIpv4,
                            'ttl' => $proxied ? 1 : 300,
                            'proxied' => $proxied,
                        ]);
                        if ($resp->successful() && (bool) $resp->json('success')) {
                            $changes++;
                            $domainChanged = true;
                        } else {
                            $errors[] = "{$host} A: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
                        }
                    }
                    // Delete any duplicate extra A records pointing elsewhere
                    for ($i = 1; $i < count($hostA); $i++) {
                        $this->client($provider)->delete("/zones/{$zoneId}/dns_records/{$hostA[$i]['id']}");
                        $changes++;
                        $domainChanged = true;
                    }
                }

                // Reconcile AAAA records
                if ($expectedIpv6 === '') {
                    foreach ($hostAAAA as $rec6) {
                        $this->client($provider)->delete("/zones/{$zoneId}/dns_records/{$rec6['id']}");
                        $changes++;
                        $domainChanged = true;
                    }
                } elseif ($hostAAAA !== []) {
                    $primary6 = $hostAAAA[0];
                    $ip6 = trim((string) ($primary6['content'] ?? ''));
                    $proxied6 = $disableProxy ? false : (bool) ($primary6['proxied'] ?? false);
                    if (! $this->sameIpv6($ip6, $expectedIpv6) || ($disableProxy && ! empty($primary6['proxied']))) {
                        $resp = $this->client($provider)->put("/zones/{$zoneId}/dns_records/{$primary6['id']}", [
                            'type' => 'AAAA',
                            'name' => $host,
                            'content' => $expectedIpv6,
                            'ttl' => $proxied6 ? 1 : 300,
                            'proxied' => $proxied6,
                        ]);
                        if ($resp->successful() && (bool) $resp->json('success')) {
                            $changes++;
                            $domainChanged = true;
                        } else {
                            $errors[] = "{$host} AAAA: " . ($resp->json('errors.0.message') ?? 'HTTP ' . $resp->status());
                        }
                    }
                    for ($i = 1; $i < count($hostAAAA); $i++) {
                        $this->client($provider)->delete("/zones/{$zoneId}/dns_records/{$hostAAAA[$i]['id']}");
                        $changes++;
                        $domainChanged = true;
                    }
                }
            }

            Cache::forget("rivo_cf_web_dns_{$provider->id}_{$zoneId}");
            if ($domainChanged) {
                $fixedDomains++;
            }
        }

        return [
            'fixed_domains' => $fixedDomains,
            'changes' => $changes,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<string, string> domain => zone_id
     */
    private function cachedZoneIdMap(DnsProvider $provider, bool $fresh = false): array
    {
        $key = "rivo_cf_zone_map_{$provider->id}";
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 60, function () use ($provider): array {
            $map = [];
            foreach ($this->listRemoteZones($provider) as $z) {
                $name = strtolower(rtrim(trim((string) ($z['name'] ?? '')), '.'));
                $id = trim((string) ($z['id'] ?? ''));
                if ($name !== '' && $id !== '') {
                    $map[$name] = $id;
                }
            }

            return $map;
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cachedWebRecordsForZone(DnsProvider $provider, string $zoneId, string $domain, bool $fresh = false): array
    {
        $key = "rivo_cf_web_dns_{$provider->id}_{$zoneId}";
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 30, function () use ($provider, $zoneId, $domain): array {
            $records = [];
            foreach (['A', 'AAAA', 'CNAME'] as $type) {
                $resp = $this->client($provider)->get("/zones/{$zoneId}/dns_records", [
                    'type' => $type,
                    'per_page' => 100,
                ]);
                if (! $resp->successful() || ! (bool) $resp->json('success')) {
                    continue;
                }
                foreach ((array) $resp->json('result', []) as $row) {
                    $name = strtolower(rtrim((string) ($row['name'] ?? ''), '.'));
                    if ($name === $domain || $name === 'www.' . $domain) {
                        $records[] = $row;
                    }
                }
            }

            return $records;
        });
    }

    private function sameIpv6(string $a, string $b): bool
    {
        $binA = @inet_pton(trim($a));
        $binB = @inet_pton(trim($b));

        return $binA !== false && $binB !== false && $binA === $binB;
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
