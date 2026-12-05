<?php

namespace RivoCP\Dns\Services;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Illuminate\Support\Facades\Http;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

/**
 * Audits local DNS zones (dns_rr) and bound Cloudflare zones for invalid IPs,
 * duplicate SPF records, missing DMARC/CAA, bad TTLs, apex CNAMEs, and
 * Cloudflare orange-cloud proxy misconfigurations on mail/FTP hosts — with 1-click auto-fix.
 */
class DnsHealthCheckerService
{
    public function __construct(
        private readonly CloudflareDnsDriver $cloudflare,
    ) {}

    /**
     * @return array{
     *   zone: string,
     *   healthy: bool,
     *   errors: int,
     *   warnings: int,
     *   fixable: int,
     *   cloudflare_checked: bool,
     *   issues: array<int, array{code: string, severity: string, fixable: bool, record_id: ?int, message: string}>
     * }
     */
    public function auditZone(DnsZone $zone): array
    {
        $origin = rtrim(strtolower(trim((string) $zone->origin)), '.');
        $records = DnsRecord::query()
            ->where('zone', $zone->id)
            ->whereIn('active', ['Y', 'y'])
            ->get();

        $issues = [];
        $spfRecords = [];
        $hasDmarc = false;
        $hasCaa = false;

        foreach ($records as $rec) {
            $type = strtoupper(trim((string) $rec->type));
            $name = rtrim(strtolower(trim((string) $rec->name)), '.');
            $data = trim((string) $rec->data);
            $ttl = (int) ($rec->ttl ?? 3600);

            if ($type === 'A' && ! filter_var($data, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $issues[] = [
                    'code' => 'invalid_ipv4',
                    'severity' => 'error',
                    'fixable' => false,
                    'record_id' => (int) $rec->id,
                    'message' => "Ungültige IPv4-Adresse in A-Record ({$rec->name}): {$data}",
                ];
            }

            if ($type === 'AAAA' && ! filter_var($data, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $issues[] = [
                    'code' => 'invalid_ipv6',
                    'severity' => 'error',
                    'fixable' => false,
                    'record_id' => (int) $rec->id,
                    'message' => "Ungültige IPv6-Adresse in AAAA-Record ({$rec->name}): {$data}",
                ];
            }

            if ($type === 'CNAME' && ($name === '' || $name === '@' || $name === $origin)) {
                $issues[] = [
                    'code' => 'apex_cname',
                    'severity' => 'error',
                    'fixable' => false,
                    'record_id' => (int) $rec->id,
                    'message' => "Ungültiger CNAME auf Zone-Apex ({$origin}) — kollidiert mit SOA/NS.",
                ];
            }

            if ($ttl < 60 || $ttl > 86400) {
                $issues[] = [
                    'code' => 'invalid_ttl',
                    'severity' => 'warning',
                    'fixable' => true,
                    'record_id' => (int) $rec->id,
                    'message' => "Ungewöhnliche TTL ({$ttl}s) bei {$type} {$rec->name} (empfohlen: 60–86400s).",
                ];
            }

            if ($type === 'TXT') {
                if (stripos($data, 'v=spf1') === 0 && ($name === '' || $name === '@' || $name === $origin)) {
                    $spfRecords[] = $rec;
                }
                if (str_starts_with($name, '_dmarc')) {
                    $hasDmarc = true;
                }
            }

            if ($type === 'CAA') {
                $hasCaa = true;
            }
        }

        if (count($spfRecords) > 1) {
            $issues[] = [
                'code' => 'duplicate_spf',
                'severity' => 'error',
                'fixable' => true,
                'record_id' => (int) $spfRecords[1]->id,
                'message' => 'Mehrere v=spf1 TXT-Records auf dem Apex gefunden (' . count($spfRecords) . ' Stück — RFC-Verstoß!).',
            ];
        }

        if (! $hasDmarc) {
            $issues[] = [
                'code' => 'missing_dmarc',
                'severity' => 'warning',
                'fixable' => true,
                'record_id' => null,
                'message' => "Fehlender _dmarc.{$origin} TXT-Record für E-Mail-Schutz.",
            ];
        }

        if (! $hasCaa) {
            $issues[] = [
                'code' => 'missing_caa',
                'severity' => 'warning',
                'fixable' => true,
                'record_id' => null,
                'message' => "Fehlender CAA-Record (0 issue \"letsencrypt.org\") für {$origin}.",
            ];
        }

        // Optional live Cloudflare check (orange-cloud proxy on mail/ftp records)
        $cfChecked = false;
        [$binding, $provider] = $this->resolveCloudflare($zone);
        if ($binding && $provider) {
            $cfChecked = true;
            foreach ($this->fetchCloudflareRecords($provider, $binding) as $cfRec) {
                $cfName = strtolower((string) ($cfRec['name'] ?? ''));
                $cfProxied = (bool) ($cfRec['proxied'] ?? false);
                if ($cfProxied && preg_match('/^(mail|mx|smtp|imap|pop|ftp|mta-sts)\./', $cfName)) {
                    $issues[] = [
                        'code' => 'cf_proxied_mail_host',
                        'severity' => 'error',
                        'fixable' => true,
                        'record_id' => null,
                        'message' => "Cloudflare Orange-Cloud Proxy aktiv auf {$cfName} — blockiert Mail/FTP!",
                    ];
                }
            }
        }

        $errors = count(array_filter($issues, fn ($i) => $i['severity'] === 'error'));
        $warnings = count(array_filter($issues, fn ($i) => $i['severity'] === 'warning'));
        $fixable = count(array_filter($issues, fn ($i) => $i['fixable']));

        return [
            'zone' => $origin,
            'healthy' => $errors === 0 && $warnings === 0,
            'errors' => $errors,
            'warnings' => $warnings,
            'fixable' => $fixable,
            'cloudflare_checked' => $cfChecked,
            'issues' => $issues,
        ];
    }

    /**
     * Automatically fixes all fixable local & Cloudflare DNS issues and syncs Cloudflare if bound.
     *
     * @return array{fixed: int, cloudflare_synced: int, remaining_issues: int, actions: array<int, string>}
     */
    public function autoFixZone(DnsZone $zone): array
    {
        $origin = rtrim(strtolower(trim((string) $zone->origin)), '.');
        $audit = $this->auditZone($zone);
        $fixed = 0;
        $actions = [];

        foreach ($audit['issues'] as $issue) {
            if (! $issue['fixable']) {
                continue;
            }

            switch ($issue['code']) {
                case 'invalid_ttl':
                    if ($issue['record_id']) {
                        DnsRecord::query()->where('id', $issue['record_id'])->update(['ttl' => 3600]);
                        $fixed++;
                        $actions[] = "TTL auf 3600s korrigiert (Record #{$issue['record_id']})";
                    }
                    break;

                case 'duplicate_spf':
                    $spfs = DnsRecord::query()
                        ->where('zone', $zone->id)
                        ->where('type', 'TXT')
                        ->whereIn('active', ['Y', 'y'])
                        ->get()
                        ->filter(fn ($r) => stripos(trim((string) $r->data), 'v=spf1') === 0)
                        ->values();
                    foreach ($spfs->slice(1) as $dup) {
                        $dup->active = 'N';
                        $dup->save();
                        $fixed++;
                        $actions[] = "Doppelten SPF-Record #{$dup->id} deaktiviert";
                    }
                    break;

                case 'missing_dmarc':
                    DnsRecord::query()->updateOrCreate(
                        ['zone' => $zone->id, 'name' => "_dmarc.{$origin}.", 'type' => 'TXT'],
                        [
                            'server_id' => $zone->server_id,
                            'data' => "v=DMARC1; p=quarantine; rua=mailto:postmaster@{$origin}; adkim=r; aspf=r",
                            'aux' => 0,
                            'ttl' => 3600,
                            'active' => 'Y',
                        ]
                    );
                    $fixed++;
                    $actions[] = "_dmarc.{$origin} TXT angelegt";
                    break;

                case 'missing_caa':
                    DnsRecord::query()->updateOrCreate(
                        ['zone' => $zone->id, 'name' => "{$origin}.", 'type' => 'CAA'],
                        [
                            'server_id' => $zone->server_id,
                            'data' => '0 issue "letsencrypt.org"',
                            'aux' => 0,
                            'ttl' => 3600,
                            'active' => 'Y',
                        ]
                    );
                    $fixed++;
                    $actions[] = "CAA-Record (letsencrypt.org) für {$origin} angelegt";
                    break;
            }
        }

        // Fix Cloudflare orange-cloud on mail/FTP records and push local zone sync
        $cfSynced = 0;
        [$binding, $provider] = $this->resolveCloudflare($zone);
        if ($binding && $provider) {
            $base = rtrim($provider->endpoint_url ?: 'https://api.cloudflare.com/client/v4', '/');
            foreach ($this->fetchCloudflareRecords($provider, $binding) as $cfRec) {
                $cfName = strtolower((string) ($cfRec['name'] ?? ''));
                $cfId = (string) ($cfRec['id'] ?? '');
                if ($cfId !== '' && (bool) ($cfRec['proxied'] ?? false) && preg_match('/^(mail|mx|smtp|imap|pop|ftp|mta-sts)\./', $cfName)) {
                    $resp = Http::baseUrl($base)
                        ->withToken($provider->decryptedToken())
                        ->acceptJson()
                        ->timeout(10)
                        ->patch("/zones/{$binding->external_zone_id}/dns_records/{$cfId}", ['proxied' => false]);
                    if ($resp->successful()) {
                        $fixed++;
                        $actions[] = "Cloudflare Proxy deaktiviert (DNS-only) für {$cfName}";
                    }
                }
            }

            $syncRes = $this->cloudflare->syncZone($provider, $zone, $binding);
            $cfSynced = (int) ($syncRes['synced'] ?? 0);
        }

        $after = $this->auditZone($zone);

        return [
            'fixed' => $fixed,
            'cloudflare_synced' => $cfSynced,
            'remaining_issues' => count($after['issues']),
            'actions' => $actions,
        ];
    }

    /**
     * @return array{0: ?DnsZoneBinding, 1: ?DnsProvider}
     */
    private function resolveCloudflare(DnsZone $zone): array
    {
        $binding = DnsZoneBinding::query()->where('zone_id', $zone->id)->first();
        if (! $binding || empty($binding->external_zone_id)) {
            return [null, null];
        }

        $provider = DnsProvider::query()
            ->where('id', $binding->provider_id)
            ->where('driver', 'cloudflare')
            ->where('active', 'y')
            ->first();

        return [$binding, $provider];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCloudflareRecords(DnsProvider $provider, DnsZoneBinding $binding): array
    {
        try {
            $base = rtrim($provider->endpoint_url ?: 'https://api.cloudflare.com/client/v4', '/');
            $resp = Http::baseUrl($base)
                ->withToken($provider->decryptedToken())
                ->acceptJson()
                ->timeout(8)
                ->get("/zones/{$binding->external_zone_id}/dns_records", ['per_page' => 100]);

            return $resp->successful() ? (array) $resp->json('result', []) : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
