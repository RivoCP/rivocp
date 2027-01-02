<?php

namespace RivoCP\Mail\Services;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\MailDomain;
use App\Models\Server;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;
use RivoCP\Mail\Models\MailDomainSecurity;

/**
 * Automatically generates RSA-2048 DKIM keys (native PHP OpenSSL, zero shell calls)
 * and provisions MX (central PTR), SPF, DKIM, DMARC, MTA-STS, TLS-RPT & BIMI records
 * into local DNS (BIND9/PowerDNS) and automatically pushes them to Cloudflare when configured.
 */
class AutoMailDnsProvisioner
{
    public function __construct(
        private readonly MailSecurityDnsGenerator $dnsGenerator,
        private readonly CloudflareDnsDriver $cloudflare,
    ) {}

    /**
     * Ensure the MailDomain has a valid DKIM keypair & selector, generating one if missing.
     *
     * @return array{generated: bool, selector: string, public_key_b64: string, bits: int}
     */
    public function ensureDkimKeypair(MailDomain $domain, int $keyBits = 2048): array
    {
        $selector = trim((string) ($domain->dkim_selector ?: 'default'));
        $bits = in_array($keyBits, [1024, 2048, 4096], true) ? $keyBits : 2048;
        $generated = false;

        if (empty($domain->dkim_private) || empty($domain->dkim_public)) {
            $opts = [
                'private_key_bits' => $bits,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ];

            $res = @openssl_pkey_new($opts);
            if ($res === false) {
                $candidates = [
                    dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                    '/etc/ssl/openssl.cnf',
                    '/usr/lib/ssl/openssl.cnf',
                ];
                foreach ($candidates as $cnf) {
                    if (is_file($cnf)) {
                        $opts['config'] = $cnf;
                        $res = @openssl_pkey_new($opts);
                        if ($res !== false) {
                            break;
                        }
                    }
                }
            }

            if ($res !== false) {
                $privateKey = '';
                openssl_pkey_export($res, $privateKey, null, $opts);
                $details = openssl_pkey_get_details($res);
                $publicKey = is_array($details) ? (string) ($details['key'] ?? '') : '';

                if ($privateKey !== '' && $publicKey !== '') {
                    $domain->dkim = 'y';
                    $domain->dkim_selector = $selector;
                    $domain->dkim_private = $privateKey;
                    $domain->dkim_public = $publicKey;
                    $domain->save();
                    $generated = true;
                }
            }
        }

        $b64 = preg_replace('/-----BEGIN [A-Z ]+-----|-----END [A-Z ]+-----|\s+/', '', (string) $domain->dkim_public);

        return [
            'generated' => $generated,
            'selector' => $selector,
            'public_key_b64' => (string) $b64,
            'bits' => $bits,
        ];
    }

    /**
     * Inspect current DNS records (local BIND9 or Cloudflare-synced) for a MailDomain
     * and return a structured diff of present, missing, and duplicate Mail DNS entries
     * BEFORE mutating anything.
     *
     * @return array{
     *   domain: string,
     *   is_cloudflare: bool,
     *   dmarc_live: ?string,
     *   dmarc_policy: ?string,
     *   present: int,
     *   missing: int,
     *   duplicates: int,
     *   items: array<int, array{key: string, label: string, status: string, type: string, name: string, proposed: string, existing: array<int, string>}>
     * }
     */
    public function inspectMailDns(MailDomain $domain): array
    {
        $domainName = rtrim(strtolower((string) $domain->domain), '.');
        $zone = \Illuminate\Support\Facades\Schema::hasTable('dns_soa')
            ? DnsZone::withoutGlobalScopes()->where('origin', $domainName . '.')->first()
            : null;

        $isCloudflare = false;
        if ($zone && \Illuminate\Support\Facades\Schema::hasTable('rivo_dns_zone_bindings')) {
            $binding = DnsZoneBinding::withoutGlobalScopes()->with('provider')->where('zone_id', $zone->id)->first();
            $isCloudflare = (bool) ($binding && $binding->provider?->driver === 'cloudflare');
        }

        // Auto-bind & import matching Cloudflare zone on demand when Cloudflare is active (zero manual clicks)
        if (! $isCloudflare && \Illuminate\Support\Facades\Schema::hasTable('rivo_dns_providers')) {
            $cacheKey = 'rivocp:cf_autobind:' . $domainName;
            if (! \Illuminate\Support\Facades\Cache::has($cacheKey)) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addMinutes(5));
                $cfProvider = \RivoCP\Dns\Models\DnsProvider::withoutGlobalScopes()
                    ->where('driver', 'cloudflare')
                    ->where('active', 'y')
                    ->whereNotNull('api_token_enc')
                    ->where('api_token_enc', '!=', '')
                    ->orderByDesc('id')
                    ->first();
                if ($cfProvider) {
                    try {
                        app(\RivoCP\Dns\Drivers\CloudflareDnsDriver::class)->importManagedZones(
                            $cfProvider,
                            (int) ($domain->server_id ?: 1),
                            [$domainName]
                        );
                        $zone = DnsZone::withoutGlobalScopes()->where('origin', $domainName . '.')->first();
                        if ($zone && \Illuminate\Support\Facades\Schema::hasTable('rivo_dns_zone_bindings')) {
                            $binding = DnsZoneBinding::withoutGlobalScopes()->with('provider')->where('zone_id', $zone->id)->first();
                            $isCloudflare = (bool) ($binding && $binding->provider?->driver === 'cloudflare');
                        }
                    } catch (\Throwable) {
                        // Fall back cleanly if Cloudflare API is temporarily unreachable
                    }
                }
            }
        }

        $existingRows = ($zone && \Illuminate\Support\Facades\Schema::hasTable('dns_rr'))
            ? DnsRecord::withoutGlobalScopes()->where('zone', $zone->id)->whereIn('active', ['Y', 'y'])->get()
            : collect();

        $server = Server::query()->where('server_id', $domain->server_id)->first();
        $mailServerPtr = $server?->server_name ?: ('mail.' . $domainName);
        $security = \Illuminate\Support\Facades\Schema::hasTable('rivo_mail_domain_security')
            ? MailDomainSecurity::withoutGlobalScopes()->where('mail_domain_id', $domain->domain_id)->first()
            : null;
        $reportEmail = $security?->tls_rpt_email ?: ('postmaster@' . $domainName);

        $recommended = $this->dnsGenerator->recommendedRecords(
            domain: $domainName,
            mailServerPtr: $mailServerPtr,
            reportEmail: $reportEmail,
            bimiSvgUrl: $security?->bimi_svg_url,
            bimiVmcUrl: $security?->bimi_vmc_url,
        );

        $dkimB64 = preg_replace('/-----BEGIN [A-Z ]+-----|-----END [A-Z ]+-----|\s+/', '', (string) ($domain->dkim_public ?? ''));
        $selector = trim((string) ($domain->dkim_selector ?: 'default'));
        if ($dkimB64 !== '') {
            $recommended[] = [
                'type' => 'TXT',
                'name' => "{$selector}._domainkey.{$domainName}.",
                'data' => "v=DKIM1; k=rsa; p={$dkimB64}",
                'aux' => 0,
                'ttl' => 3600,
                'purpose' => 'DKIM',
            ];
        }

        if ($security && ($security->dane_enabled === 'y' || $security->dane_enabled === true)) {
            $spkiHash = MailDeliverabilityAuditService::localMailSpkiSha256();
            if ($spkiHash !== null) {
                $recommended[] = [
                    'type' => 'TLSA',
                    'name' => "_25._tcp.mail.{$domainName}.",
                    'data' => "3 1 1 {$spkiHash}",
                    'aux' => 0,
                    'ttl' => 3600,
                    'purpose' => 'DANE TLSA',
                ];
            }
        }

        $items = [];
        $present = 0;
        $missing = 0;
        $duplicates = 0;
        $dmarcLive = null;
        $dmarcPolicy = null;

        foreach ($recommended as $rec) {
            $type = strtoupper((string) ($rec['type'] ?? 'TXT'));
            $nameNorm = rtrim(strtolower((string) ($rec['name'] ?? $domainName)), '.');
            $proposed = (string) ($rec['data'] ?? '');
            $purpose = (string) ($rec['purpose'] ?? $type);

            // Classify semantic matcher so e.g. an existing SPF or DMARC record is recognized even if value differs slightly
            $matches = $existingRows->filter(function ($row) use ($type, $nameNorm, $proposed): bool {
                $rType = strtoupper((string) $row->type);
                $rName = rtrim(strtolower((string) $row->name), '.');
                $rData = trim((string) $row->data, " \t\n\r\0\x0B\"");

                if ($rType !== $type || $rName !== $nameNorm) {
                    return false;
                }
                if ($type === 'TXT' && str_starts_with(strtolower($proposed), 'v=spf1')) {
                    return str_starts_with(strtolower($rData), 'v=spf1');
                }
                if ($type === 'TXT' && str_starts_with(strtolower($proposed), 'v=dmarc1')) {
                    return str_starts_with(strtolower($rData), 'v=dmarc1');
                }
                if ($type === 'TXT' && str_starts_with(strtolower($proposed), 'v=dkim1')) {
                    return str_starts_with(strtolower($rData), 'v=dkim1');
                }
                if ($type === 'TXT' && str_starts_with(strtolower($proposed), 'v=stsv1')) {
                    return str_starts_with(strtolower($rData), 'v=stsv1');
                }
                if ($type === 'TXT' && str_starts_with(strtolower($proposed), 'v=tlsrptv1')) {
                    return str_starts_with(strtolower($rData), 'v=tlsrptv1');
                }

                return true;
            })->values();

            $existingValues = $matches->map(fn ($r) => trim((string) $r->data, '"'))->all();

            if (str_starts_with($nameNorm, '_dmarc.') && ! empty($existingValues)) {
                $dmarcLive = $existingValues[0];
                if (preg_match('/\bp=(none|quarantine|reject)\b/i', $dmarcLive, $m)) {
                    $dmarcPolicy = strtolower($m[1]);
                }
            }

            $isSingleValueType = $type === 'TXT' && (
                str_starts_with(strtolower($proposed), 'v=spf1')
                || str_starts_with(strtolower($proposed), 'v=dmarc1')
                || str_starts_with(strtolower($proposed), 'v=stsv1')
                || str_starts_with(strtolower($proposed), 'v=tlsrptv1')
            );

            if ($matches->isEmpty()) {
                $status = 'missing';
                $missing++;
            } elseif ($isSingleValueType && $matches->count() > 1) {
                $status = 'duplicate';
                $duplicates++;
            } else {
                $status = 'present';
                $present++;
            }

            $items[] = [
                'key' => $type . ':' . $nameNorm,
                'label' => $purpose !== '' ? $purpose : ($type . ' ' . $nameNorm),
                'status' => $status,
                'type' => $type,
                'name' => $nameNorm . '.',
                'proposed' => $proposed,
                'aux' => (int) ($rec['aux'] ?? 0),
                'ttl' => (int) ($rec['ttl'] ?? 3600),
                'existing' => $existingValues,
                'existing_records' => $matches->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'data' => trim((string) $r->data, '"'),
                ])->values()->all(),
            ];
        }

        return [
            'domain' => $domainName,
            'is_cloudflare' => $isCloudflare,
            'dmarc_live' => $dmarcLive,
            'dmarc_policy' => $dmarcPolicy,
            'present' => $present,
            'missing' => $missing,
            'duplicates' => $duplicates,
            'items' => $items,
        ];
    }

    /**
     * Provision ONLY missing Mail DNS records (never duplicates existing MX/SPF/DMARC/DKIM records).
     *
     * @return array{created: int, skipped: int, is_cloudflare: bool}
     */
    public function provisionMissing(MailDomain $domain): array
    {
        $this->ensureDkimKeypair($domain);
        $report = $this->inspectMailDns($domain->fresh() ?? $domain);
        $domainName = $report['domain'];

        $zone = DnsZone::withoutGlobalScopes()->firstOrCreate(
            ['origin' => $domainName . '.'],
            [
                'server_id' => (int) ($domain->server_id ?: 1),
                'ns' => 'ns1.' . $domainName . '.',
                'mbox' => 'hostmaster.' . $domainName . '.',
                'active' => 'Y',
            ]
        );

        $created = 0;
        $skipped = 0;
        foreach ($report['items'] as $item) {
            if ($item['status'] !== 'missing') {
                $skipped++;
                continue;
            }

            DnsRecord::create([
                'server_id' => (int) ($zone->server_id ?: 1),
                'zone' => $zone->id,
                'name' => $item['name'],
                'type' => $item['type'],
                'data' => $item['proposed'],
                'aux' => (int) $item['aux'],
                'ttl' => (int) $item['ttl'],
                'active' => 'Y',
            ]);
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'is_cloudflare' => $report['is_cloudflare'],
        ];
    }

    /**
     * Remove duplicate single-value Mail DNS records (e.g. multiple _dmarc or SPF TXT records),
     * keeping the user-selected record ID (or the first matching record) and deleting extras
     * via Eloquent so Cloudflare / BIND9 sync observers fire cleanly.
     *
     * @param  array<string, int>  $keepRecordIds  Map of item key (e.g. "TXT:_dmarc.example.com") => dns_rr.id to keep
     * @return array{deleted: int, kept: int, is_cloudflare: bool}
     */
    public function deduplicateMailDns(MailDomain $domain, array $keepRecordIds = []): array
    {
        $report = $this->inspectMailDns($domain->fresh() ?? $domain);
        $deleted = 0;
        $kept = 0;

        foreach ($report['items'] as $item) {
            if ($item['status'] !== 'duplicate') {
                continue;
            }
            $records = (array) ($item['existing_records'] ?? []);
            if (count($records) < 2) {
                continue;
            }

            $key = (string) $item['key'];
            $keepId = isset($keepRecordIds[$key]) ? (int) $keepRecordIds[$key] : (int) ($records[0]['id'] ?? 0);
            $validIds = array_map(static fn (array $r): int => (int) $r['id'], $records);
            if (! in_array($keepId, $validIds, true)) {
                $keepId = $validIds[0];
            }

            foreach ($validIds as $id) {
                if ($id === $keepId) {
                    $kept++;
                    continue;
                }
                $rec = DnsRecord::withoutGlobalScopes()->find($id);
                if ($rec) {
                    $rec->delete();
                    $deleted++;
                }
            }
        }

        return [
            'deleted' => $deleted,
            'kept' => $kept,
            'is_cloudflare' => $report['is_cloudflare'],
        ];
    }

    /**
     * Provision Auto-DKIM + all Mail Security DNS records into local DNS and Cloudflare (if configured).
     *
     * @return array{
     *   domain: string,
     *   mail_server_ptr: string,
     *   dkim_generated: bool,
     *   dkim_selector: string,
     *   records_prepared: int,
     *   local_dns_upserted: int,
     *   cloudflare_synced: int,
     *   cloudflare_errors: array<int, string>
     * }
     */
    public function provision(MailDomain $domain): array
    {
        $domainName = rtrim(strtolower((string) $domain->domain), '.');
        $dkim = $this->ensureDkimKeypair($domain);

        $security = MailDomainSecurity::query()->where('mail_domain_id', $domain->domain_id)->first();
        $server = Server::query()->where('server_id', $domain->server_id)->first();
        $mailServerPtr = $server?->server_name ?: ('mail.' . $domainName);
        $reportEmail = $security?->tls_rpt_email ?: ('postmaster@' . $domainName);

        $records = $this->dnsGenerator->recommendedRecords(
            domain: $domainName,
            mailServerPtr: $mailServerPtr,
            reportEmail: $reportEmail,
            bimiSvgUrl: $security?->bimi_svg_url,
            bimiVmcUrl: $security?->bimi_vmc_url,
        );

        if ($dkim['public_key_b64'] !== '') {
            $records[] = [
                'name' => "{$dkim['selector']}._domainkey.{$domainName}.",
                'type' => 'TXT',
                'data' => "v=DKIM1; t=s; p={$dkim['public_key_b64']}",
                'ttl' => 3600,
            ];
        }

        // 1. Upsert into local DNS zone if present
        $zone = DnsZone::query()
            ->where('origin', $domainName . '.')
            ->orWhere('origin', $domainName)
            ->first();

        $localUpserted = 0;
        if ($zone) {
            foreach ($records as $rec) {
                DnsRecord::query()->updateOrCreate(
                    [
                        'zone' => $zone->id,
                        'name' => $rec['name'],
                        'type' => $rec['type'],
                    ],
                    [
                        'server_id' => $zone->server_id,
                        'data' => $rec['data'],
                        'aux' => (int) ($rec['aux'] ?? 0),
                        'ttl' => (int) ($rec['ttl'] ?? 3600),
                        'active' => 'Y',
                    ]
                );
                $localUpserted++;
            }
        }

        // 2. If Cloudflare is bound to this zone (or active provider manages this domain), sync automatically!
        $cfSynced = 0;
        $cfErrors = [];

        if ($zone) {
            $binding = DnsZoneBinding::query()->where('zone_id', $zone->id)->first();
            if ($binding) {
                $provider = DnsProvider::query()
                    ->where('id', $binding->provider_id)
                    ->where('driver', 'cloudflare')
                    ->where('active', 'y')
                    ->first();

                if ($provider) {
                    $syncRes = $this->cloudflare->syncZone($provider, $zone, $binding);
                    $cfSynced = $syncRes['synced'];
                    $cfErrors = $syncRes['errors'];
                }
            }
        }

        return [
            'domain' => $domainName,
            'mail_server_ptr' => $mailServerPtr,
            'dkim_generated' => $dkim['generated'],
            'dkim_selector' => $dkim['selector'],
            'records_prepared' => count($records),
            'local_dns_upserted' => $localUpserted,
            'cloudflare_synced' => $cfSynced,
            'cloudflare_errors' => $cfErrors,
        ];
    }

    /**
     * 1-Click Zero-Config MTA-STS & TLS-RPT enablement (RFC 8461 & RFC 8460):
     * auto-resolves MX/PTR & postmaster report address, persists rivo_mail_domain_security
     * (triggering rivocpd HTTPS policy & ACME cert provisioning), upserts DNS records,
     * and syncs Cloudflare automatically if bound.
     *
     * @return array{
     *   domain: string,
     *   mode: string,
     *   policy_id: string,
     *   policy_url: string,
     *   policy_text: string,
     *   mail_server_ptr: string,
     *   local_dns_upserted: int,
     *   cloudflare_synced: int
     * }
     */
    public function enableMtaSts(
        MailDomain $domain,
        string $mode = 'testing',
        int $maxAge = 604800,
        ?string $reportEmail = null,
    ): array {
        $domainName = rtrim(strtolower(trim((string) $domain->domain)), '.');
        $safeMode = in_array($mode, ['testing', 'enforce', 'none'], true) ? $mode : 'testing';
        $safeMaxAge = max(86400, $maxAge);

        $server = Server::query()->where('server_id', $domain->server_id)->first();
        $mailServerPtr = rtrim(strtolower((string) ($server?->server_name ?: ('mail.' . $domainName))), '.');
        $effectiveReportEmail = trim((string) $reportEmail) !== ''
            ? trim((string) $reportEmail)
            : ('postmaster@' . $domainName);

        $policyId = date('YmdHis');

        MailDomainSecurity::query()->updateOrCreate(
            ['mail_domain_id' => $domain->domain_id],
            [
                'sys_userid' => (int) ($domain->sys_userid ?? 1),
                'sys_groupid' => (int) ($domain->sys_groupid ?? 1),
                'mta_sts_mode' => $safeMode,
                'mta_sts_max_age' => $safeMaxAge,
                'tls_rpt_email' => $effectiveReportEmail,
            ]
        );

        $records = $this->dnsGenerator->mtaStsRecords($domainName, $mailServerPtr, $effectiveReportEmail, $policyId);
        $zone = DnsZone::query()
            ->where('origin', $domainName . '.')
            ->orWhere('origin', $domainName)
            ->first();

        $localUpserted = 0;
        $cfSynced = 0;

        if ($zone) {
            foreach ($records as $rec) {
                DnsRecord::query()->updateOrCreate(
                    [
                        'zone' => $zone->id,
                        'name' => $rec['name'],
                        'type' => $rec['type'],
                    ],
                    [
                        'server_id' => $zone->server_id,
                        'data' => $rec['data'],
                        'aux' => 0,
                        'ttl' => (int) ($rec['ttl'] ?? 3600),
                        'active' => $safeMode === 'none' ? 'N' : 'Y',
                    ]
                );
                $localUpserted++;
            }

            $binding = DnsZoneBinding::query()->where('zone_id', $zone->id)->first();
            if ($binding) {
                $provider = DnsProvider::query()
                    ->where('id', $binding->provider_id)
                    ->where('driver', 'cloudflare')
                    ->where('active', 'y')
                    ->first();

                if ($provider) {
                    $syncRes = $this->cloudflare->syncZone($provider, $zone, $binding);
                    $cfSynced = $syncRes['synced'];
                }
            }
        }

        return [
            'domain' => $domainName,
            'mode' => $safeMode,
            'policy_id' => $policyId,
            'policy_url' => "https://mta-sts.{$domainName}/.well-known/mta-sts.txt",
            'policy_text' => $this->dnsGenerator->mtaStsPolicyFile($mailServerPtr, $safeMode, $safeMaxAge),
            'mail_server_ptr' => $mailServerPtr,
            'local_dns_upserted' => $localUpserted,
            'cloudflare_synced' => $cfSynced,
        ];
    }
}
