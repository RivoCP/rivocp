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
