<?php

namespace RivoCP\Mail\Services;

/**
 * Generates modern RFC-compliant email security DNS records for a mail domain:
 * SPF, DMARC, MTA-STS (RFC 8461), and TLS-RPT (RFC 8460).
 */
class MailSecurityDnsGenerator
{
    /**
     * @return array<int, array{name: string, type: string, data: string, ttl: int}>
     */
    public function recommendedRecords(string $domain, string $reportEmail, ?string $policyId = null): array
    {
        $domain = rtrim(strtolower(trim($domain)), '.');
        $stsId = $policyId ?: date('YmdHis');

        return [
            [
                'name' => $domain . '.',
                'type' => 'TXT',
                'data' => 'v=spf1 mx a ~all',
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
                'name' => '_smtp._tls.' . $domain . '.',
                'type' => 'TXT',
                'data' => "v=TLSRPTv1; rua=mailto:{$reportEmail}",
                'ttl' => 3600,
            ],
        ];
    }

    /**
     * Generates the /.well-known/mta-sts.txt policy file body (RFC 8461).
     *
     * @param  array<int, string>  $mxHosts
     */
    public function mtaStsPolicyFile(array $mxHosts, string $mode = 'testing', int $maxAge = 604800): string
    {
        $lines = [
            'version: STSv1',
            'mode: ' . (in_array($mode, ['enforce', 'testing', 'none'], true) ? $mode : 'testing'),
        ];

        foreach ($mxHosts as $mx) {
            $mx = rtrim(strtolower(trim($mx)), '.');
            if ($mx !== '') {
                $lines[] = 'mx: ' . $mx;
            }
        }

        $lines[] = 'max_age: ' . max(86400, $maxAge);

        return implode("\n", $lines) . "\n";
    }
}
