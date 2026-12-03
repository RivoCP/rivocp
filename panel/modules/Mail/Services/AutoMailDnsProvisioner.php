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
     * @return array{generated: bool, selector: string, public_key_b64: string}
     */
    public function ensureDkimKeypair(MailDomain $domain): array
    {
        $selector = trim((string) ($domain->dkim_selector ?: 'default'));
        $generated = false;

        if (empty($domain->dkim_private) || empty($domain->dkim_public)) {
            $opts = [
                'private_key_bits' => 2048,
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
}
