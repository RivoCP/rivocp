<?php

namespace RivoCP\Mail\Services;

use RivoCP\Certificates\Models\Certificate;
use RivoCP\Certificates\Services\AcmeShCommandBuilder;

/**
 * Generates modern RFC-compliant email security DNS records using ONE shared
 * Mail-Server PTR / MX hostname per mail node (not a separate PTR per domain):
 * MX, SPF, DMARC, MTA-STS (RFC 8461), TLS-RPT (RFC 8460), BIMI, and
 * centralized Mail-Server PTR DANE TLSA (RFC 6698).
 */
class MailSecurityDnsGenerator
{
    /**
     * Customer domain DNS records pointing to the mail server's central PTR hostname.
     *
     * @return array<int, array{name: string, type: string, data: string, ttl: int, aux?: int}>
     */
    public function recommendedRecords(
        string $domain,
        string $mailServerPtr,
        string $reportEmail,
        ?string $policyId = null,
        ?string $bimiSvgUrl = null,
        ?string $bimiVmcUrl = null,
    ): array {
        $domain = rtrim(strtolower(trim($domain)), '.');
        $ptr = rtrim(strtolower(trim($mailServerPtr)), '.');
        $stsId = $policyId ?: date('YmdHis');

        $records = [
            [
                'name' => $domain . '.',
                'type' => 'MX',
                'aux' => 10,
                'data' => $ptr . '.',
                'ttl' => 3600,
            ],
            [
                'name' => $domain . '.',
                'type' => 'TXT',
                'data' => "v=spf1 mx a:{$ptr} ~all",
                'ttl' => 3600,
            ],
            [
                'name' => '_dmarc.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=DMARC1; p=quarantine; rua=mailto:{$reportEmail}; adkim=r; aspf=r",
                'ttl' => 3600,
            ],
            [
                'name' => '_mta-sts.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=STSv1; id={$stsId}",
                'ttl' => 3600,
            ],
            [
                'name' => 'mta-sts.' . $domain . '.',
                'type' => 'CNAME',
                'data' => $ptr . '.',
                'ttl' => 3600,
            ],
            [
                'name' => '_smtp._tls.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=TLSRPTv1; rua=mailto:{$reportEmail}",
                'ttl' => 3600,
            ],
        ];

        if (! empty($bimiSvgUrl)) {
            $bimi = 'v=BIMI1; l=' . trim($bimiSvgUrl) . ';';
            if (! empty($bimiVmcUrl)) {
                $bimi .= ' a=' . trim($bimiVmcUrl) . ';';
            }
            $records[] = [
                'name' => 'default._bimi.' . $domain . '.',
                'type' => 'TXT',
                'data' => $bimi,
                'ttl' => 3600,
            ];
        }

        return $records;
    }

    /**
     * Generates only the 3 zero-config MTA-STS & TLS-RPT DNS records (RFC 8461 & RFC 8460).
     *
     * @return array<int, array{name: string, type: string, data: string, ttl: int}>
     */
    public function mtaStsRecords(string $domain, string $mailServerPtr, string $reportEmail, ?string $policyId = null): array
    {
        $domain = rtrim(strtolower(trim($domain)), '.');
        $ptr = rtrim(strtolower(trim($mailServerPtr)), '.');
        $stsId = $policyId ?: date('YmdHis');

        return [
            [
                'name' => 'mta-sts.' . $domain . '.',
                'type' => 'CNAME',
                'data' => $ptr . '.',
                'ttl' => 3600,
            ],
            [
                'name' => '_mta-sts.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=STSv1; id={$stsId}",
                'ttl' => 3600,
            ],
            [
                'name' => '_smtp._tls.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=TLSRPTv1; rua=mailto:{$reportEmail}",
                'ttl' => 3600,
            ],
        ];
    }

    /**
     * Generates the /.well-known/mta-sts.txt policy file body referencing the central mail server PTR.
     */
    public function mtaStsPolicyFile(string $mailServerPtr, string $mode = 'testing', int $maxAge = 604800): string
    {
        $ptr = rtrim(strtolower(trim($mailServerPtr)), '.');
        $safeMode = in_array($mode, ['enforce', 'testing', 'none'], true) ? $mode : 'testing';

        return implode("\n", [
            'version: STSv1',
            'mode: ' . $safeMode,
            'mx: ' . $ptr,
            'max_age: ' . max(86400, $maxAge),
        ]) . "\n";
    }

    /**
     * Centralized DANE TLSA 3 1 1 record for the mail server's single PTR hostname.
     *
     * @return array{name: string, type: string, data: string, ttl: int}|null
     */
    public function sharedPtrDaneRecord(?Certificate $mailServerCert): ?array
    {
        if (! $mailServerCert) {
            return null;
        }

        return app(AcmeShCommandBuilder::class)->daneTlsaRecord($mailServerCert, 25);
    }
}
