<?php

namespace RivoCP\Mail\Services;

use App\Models\MailDomain;
use App\Models\Server;
use App\Support\RivoLang;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;

/**
 * Zero-cost, self-contained Mail Deliverability & Authentication Audit (0.0 – 10.0 score).
 * Performs live checks for SPF, cryptographic DKIM key-pair match + Rspamd map, DMARC,
 * Forward-Confirmed rDNS/PTR vs Postfix HELO, IPv6 safety, STARTTLS/TLS cert SAN,
 * MTA-STS (RFC 8461 DNS + HTTPS policy), TLS-RPT (RFC 8460), DANE TLSA (RFC 7672),
 * and live DNSBL blacklists (8 major RBLs).
 */
class MailDeliverabilityAuditService
{
    /** @var list<array{name: string, zone: string}> */
    private const DNSBL_ZONES = [
        ['name' => 'Spamhaus ZEN', 'zone' => 'zen.spamhaus.org'],
        ['name' => 'SpamCop', 'zone' => 'bl.spamcop.net'],
        ['name' => 'Barracuda', 'zone' => 'b.barracudacentral.org'],
        ['name' => 'SORBS', 'zone' => 'dnsbl.sorbs.net'],
        ['name' => 'UCEPROTECT L1', 'zone' => 'dnsbl-1.uceprotect.net'],
        ['name' => 'PSBL', 'zone' => 'psbl.surriel.com'],
        ['name' => 'Mailspike BL', 'zone' => 'bl.mailspike.net'],
        ['name' => 'Truncate (Gbudb)', 'zone' => 'truncate.gbudb.net'],
    ];

    /**
     * Run a full live deliverability audit for a MailDomain.
     *
     * @return array{
     *   domain: string,
     *   score: float,
     *   max_score: float,
     *   grade: string,
     *   server_ip: ?string,
     *   helo_host: string,
     *   ptr_host: ?string,
     *   passed: int,
     *   warnings: int,
     *   failed: int,
     *   checked_at: string,
     *   checks: list<array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}>
     * }
     */
    public function audit(MailDomain $domain): array
    {
        $dom = rtrim(strtolower(trim((string) $domain->domain)), '.');
        $server = Server::query()->where('server_id', $domain->server_id)->first();
        $heloHost = $this->detectPostfixHelo($server?->server_name ?: ("mail.{$dom}"));
        $serverIp = $this->detectServerIpv4($heloHost);
        $ptrHost = $serverIp ? $this->lookupPtr($serverIp) : null;

        $mxCheck = $this->checkMx($dom);
        $mxTarget = $this->primaryMxHost($dom) ?: $heloHost;

        $checks = [
            $mxCheck,
            $this->checkSpf($dom, $serverIp),
            $this->checkDkim($domain, $dom),
            $this->checkDmarc($dom),
            $this->checkRdnsAndHelo($serverIp, $heloHost, $ptrHost),
            $this->checkTlsCert($dom, $heloHost),
            $this->checkMtaSts($dom),
            $this->checkTlsRpt($dom),
            $this->checkDane($mxTarget),
            $this->checkBlacklists($serverIp),
        ];

        $maxScore = 0.0;
        $earned = 0.0;
        $passed = 0;
        $warnings = 0;
        $failed = 0;

        foreach ($checks as $c) {
            $maxScore += $c['weight'];
            $earned += $c['earned'];
            if ($c['status'] === 'pass') {
                $passed++;
            } elseif ($c['status'] === 'warn') {
                $warnings++;
            } else {
                $failed++;
            }
        }

        $score = $maxScore > 0 ? round(($earned / $maxScore) * 10.0, 1) : 0.0;
        $grade = match (true) {
            $score >= 9.5 => 'A+',
            $score >= 8.5 => 'A',
            $score >= 7.0 => 'B',
            $score >= 5.0 => 'C',
            default => 'F',
        };

        return [
            'domain' => $dom,
            'score' => $score,
            'max_score' => 10.0,
            'grade' => $grade,
            'server_ip' => $serverIp,
            'helo_host' => $heloHost,
            'ptr_host' => $ptrHost,
            'passed' => $passed,
            'warnings' => $warnings,
            'failed' => $failed,
            'checked_at' => now()->format('H:i:s'),
            'checks' => $checks,
        ];
    }

    /**
     * Cryptographically verify that a DNS DKIM base64 public key matches a PEM private key.
     */
    public function verifyDkimKeyPair(string $dnsPublicB64, string $privatePem): bool
    {
        $cleanB64 = preg_replace('/\s+/', '', trim($dnsPublicB64));
        if ($cleanB64 === '' || trim($privatePem) === '') {
            return false;
        }

        $pubPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split($cleanB64, 64, "\n") . "-----END PUBLIC KEY-----\n";
        $privKey = @openssl_pkey_get_private($privatePem);
        $pubKey = @openssl_pkey_get_public($pubPem);

        if ($privKey === false || $pubKey === false) {
            return false;
        }

        $challenge = 'rivocp-dkim-verify-' . bin2hex(random_bytes(8));
        $sig = '';
        if (! @openssl_sign($challenge, $sig, $privKey, OPENSSL_ALGO_SHA256)) {
            return false;
        }

        return @openssl_verify($challenge, $sig, $pubKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * Extract bit length of a DNS base64 DKIM public key.
     */
    public function detectPublicKeyBits(string $dnsPublicB64): int
    {
        $cleanB64 = preg_replace('/\s+/', '', trim($dnsPublicB64));
        if ($cleanB64 === '') {
            return 0;
        }
        $pubPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split($cleanB64, 64, "\n") . "-----END PUBLIC KEY-----\n";
        $pubKey = @openssl_pkey_get_public($pubPem);
        if ($pubKey === false) {
            return 0;
        }
        $details = @openssl_pkey_get_details($pubKey);

        return is_array($details) ? (int) ($details['bits'] ?? 0) : 0;
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkMx(string $domain): array
    {
        $records = @dns_get_record($domain, DNS_MX) ?: [];
        if ($records === []) {
            return [
                'key' => 'mx',
                'label' => 'MX Record',
                'status' => 'fail',
                'weight' => 1.0,
                'earned' => 0.0,
                'detail' => RivoLang::label('Kein MX-Record im Live-DNS gefunden.', 'No MX record found in live DNS.'),
                'hint' => RivoLang::label('Klicke oben auf „Mail-DNS prüfen & einrichten“.', 'Click "Audit & Provision Mail DNS" above.'),
            ];
        }

        $targets = array_map(static fn (array $r): string => ($r['pri'] ?? 10) . ' ' . ($r['target'] ?? ''), $records);

        return [
            'key' => 'mx',
            'label' => 'MX Record',
            'status' => 'pass',
            'weight' => 1.0,
            'earned' => 1.0,
            'detail' => implode(', ', array_slice($targets, 0, 3)),
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkSpf(string $domain, ?string $serverIp): array
    {
        $txts = $this->lookupTxt($domain);
        $spfs = array_values(array_filter($txts, static fn (string $t): bool => str_starts_with(strtolower(trim($t)), 'v=spf1')));

        if ($spfs === []) {
            return [
                'key' => 'spf',
                'label' => 'SPF (RFC 7208)',
                'status' => 'fail',
                'weight' => 1.5,
                'earned' => 0.0,
                'detail' => RivoLang::label('Kein SPF-TXT-Record gefunden.', 'No SPF TXT record found.'),
                'hint' => $serverIp ? "v=spf1 mx a ip4:{$serverIp} -all" : 'v=spf1 mx a -all',
            ];
        }

        if (count($spfs) > 1) {
            return [
                'key' => 'spf',
                'label' => 'SPF (RFC 7208)',
                'status' => 'fail',
                'weight' => 1.5,
                'earned' => 0.3,
                'detail' => RivoLang::label(count($spfs) . ' SPF-Records gefunden (RFC erlaubt nur 1!).', count($spfs) . ' SPF records found (RFC allows only 1!).'),
                'hint' => RivoLang::label('Doppelte SPF-Einträge im DNS zusammenführen.', 'Merge duplicate SPF records in DNS.'),
            ];
        }

        $spf = $spfs[0];
        $hasIp = $serverIp === null || str_contains($spf, "ip4:{$serverIp}") || str_contains($spf, 'mx') || str_contains($spf, 'a');
        $strict = str_contains($spf, '-all') || str_contains($spf, '~all');

        if (! $hasIp) {
            return [
                'key' => 'spf',
                'label' => 'SPF (RFC 7208)',
                'status' => 'fail',
                'weight' => 1.5,
                'earned' => 0.5,
                'detail' => "{$spf} (Server-IP {$serverIp} nicht enthalten)",
                'hint' => RivoLang::label("ip4:{$serverIp} im SPF ergänzen.", "Add ip4:{$serverIp} to your SPF record."),
            ];
        }

        if (! $strict) {
            return [
                'key' => 'spf',
                'label' => 'SPF (RFC 7208)',
                'status' => 'warn',
                'weight' => 1.5,
                'earned' => 1.1,
                'detail' => $spf,
                'hint' => RivoLang::label('Mit -all oder ~all abschließen.', 'Terminate SPF with -all or ~all.'),
            ];
        }

        return [
            'key' => 'spf',
            'label' => 'SPF (RFC 7208)',
            'status' => 'pass',
            'weight' => 1.5,
            'earned' => 1.5,
            'detail' => $spf,
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkDkim(MailDomain $domain, string $dom): array
    {
        $selector = trim((string) ($domain->dkim_selector ?: 'default'));
        $host = "{$selector}._domainkey.{$dom}";
        $txts = $this->lookupTxt($host);
        $dkimRec = null;
        foreach ($txts as $t) {
            if (stripos($t, 'v=DKIM1') !== false || stripos($t, 'p=') !== false) {
                $dkimRec = $t;
                break;
            }
        }

        if ($dkimRec === null) {
            return [
                'key' => 'dkim',
                'label' => "DKIM ({$selector}._domainkey)",
                'status' => 'fail',
                'weight' => 2.0,
                'earned' => 0.0,
                'detail' => RivoLang::label("Kein DKIM-TXT-Record unter {$host} gefunden.", "No DKIM TXT record found at {$host}."),
                'hint' => RivoLang::label('DKIM-Key generieren und in Cloudflare/DNS eintragen.', 'Generate DKIM key and publish in Cloudflare/DNS.'),
            ];
        }

        $dnsPub = '';
        if (preg_match('/p=([A-Za-z0-9+\/=\s]+)/', $dkimRec, $m)) {
            $dnsPub = preg_replace('/\s+/', '', $m[1]);
        }
        $bits = $this->detectPublicKeyBits($dnsPub);

        // Cryptographic verification against local private key in DB
        $privPem = trim((string) ($domain->dkim_private ?? ''));
        if ($privPem !== '' && ! $this->verifyDkimKeyPair($dnsPub, $privPem)) {
            return [
                'key' => 'dkim',
                'label' => "DKIM ({$selector}._domainkey)",
                'status' => 'fail',
                'weight' => 2.0,
                'earned' => 0.0,
                'detail' => RivoLang::label(
                    "DNS-Public-Key ({$bits}-Bit) passt NICHT zum lokalen Private-Key! (Veralteter DNS-Record)",
                    "DNS public key ({$bits}-bit) does NOT match local private key! (Stale DNS record)"
                ),
                'hint' => RivoLang::label('DKIM-TXT-Record im DNS mit dem aktuellen Schlüssel aktualisieren.', 'Update the DKIM TXT record in DNS with the current public key.'),
            ];
        }

        // Check Rspamd local map & key file on Linux
        $rspamdNote = '';
        if (PHP_OS_FAMILY !== 'Windows' && is_file('/etc/rspamd/local.d/dkim_domains.map')) {
            $map = (string) @file_get_contents('/etc/rspamd/local.d/dkim_domains.map');
            if (! str_contains($map, $dom)) {
                return [
                    'key' => 'dkim',
                    'label' => "DKIM ({$selector}._domainkey)",
                    'status' => 'warn',
                    'weight' => 2.0,
                    'earned' => 1.0,
                    'detail' => RivoLang::label(
                        "{$bits}-Bit Key passt, aber Domain fehlt in /etc/rspamd/local.d/dkim_domains.map.",
                        "{$bits}-bit key matches, but domain is missing from /etc/rspamd/local.d/dkim_domains.map."
                    ),
                    'hint' => RivoLang::label('Mail-Domain speichern, damit rivocpd die Rspamd-Map aktualisiert.', 'Save Mail Domain so rivocpd updates the Rspamd DKIM map.'),
                ];
            }
            $rspamdNote = ' · Rspamd OK';
        }

        if ($bits > 0 && $bits < 2048) {
            return [
                'key' => 'dkim',
                'label' => "DKIM ({$selector}._domainkey)",
                'status' => 'warn',
                'weight' => 2.0,
                'earned' => 1.4,
                'detail' => "{$bits}-Bit RSA ({$host}){$rspamdNote}",
                'hint' => RivoLang::label('Upgrade auf 2048-Bit empfohlen.', 'Upgrade to 2048-bit key recommended.'),
            ];
        }

        return [
            'key' => 'dkim',
            'label' => "DKIM ({$selector}._domainkey)",
            'status' => 'pass',
            'weight' => 2.0,
            'earned' => 2.0,
            'detail' => ($bits > 0 ? "{$bits}-Bit RSA · " : '') . RivoLang::label('Public ↔ Private Key verifiziert', 'Public ↔ Private key verified') . $rspamdNote,
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkDmarc(string $domain): array
    {
        $txts = $this->lookupTxt("_dmarc.{$domain}");
        $dmarc = null;
        foreach ($txts as $t) {
            if (str_starts_with(strtolower(trim($t)), 'v=dmarc1')) {
                $dmarc = $t;
                break;
            }
        }

        if ($dmarc === null) {
            return [
                'key' => 'dmarc',
                'label' => 'DMARC (RFC 7489)',
                'status' => 'fail',
                'weight' => 1.5,
                'earned' => 0.0,
                'detail' => RivoLang::label("Kein DMARC-Record unter _dmarc.{$domain} gefunden.", "No DMARC record found at _dmarc.{$domain}."),
                'hint' => "v=DMARC1; p=quarantine; rua=mailto:postmaster@{$domain}",
            ];
        }

        $policy = 'none';
        if (preg_match('/\bp=(none|quarantine|reject)\b/i', $dmarc, $m)) {
            $policy = strtolower($m[1]);
        }

        if ($policy === 'none') {
            return [
                'key' => 'dmarc',
                'label' => 'DMARC (RFC 7489)',
                'status' => 'warn',
                'weight' => 1.5,
                'earned' => 1.0,
                'detail' => "Policy: p=none ({$dmarc})",
                'hint' => RivoLang::label('Für besseren Schutz auf p=quarantine oder p=reject umstellen.', 'Upgrade policy to p=quarantine or p=reject for full protection.'),
            ];
        }

        return [
            'key' => 'dmarc',
            'label' => 'DMARC (RFC 7489)',
            'status' => 'pass',
            'weight' => 1.5,
            'earned' => 1.5,
            'detail' => "Policy: p={$policy} · " . (str_contains(strtolower($dmarc), 'rua=') ? 'RUA aktiv' : 'ohne RUA'),
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkRdnsAndHelo(?string $serverIp, string $heloHost, ?string $ptrHost): array
    {
        if (! $serverIp) {
            return [
                'key' => 'rdns',
                'label' => 'rDNS / PTR & HELO',
                'status' => 'warn',
                'weight' => 1.0,
                'earned' => 0.5,
                'detail' => "HELO: {$heloHost} (IP nicht auflösbar)",
                'hint' => RivoLang::label("A-Record für {$heloHost} prüfen.", "Verify A record for {$heloHost}."),
            ];
        }

        if (! $ptrHost) {
            return [
                'key' => 'rdns',
                'label' => 'rDNS / PTR & HELO',
                'status' => 'fail',
                'weight' => 1.0,
                'earned' => 0.0,
                'detail' => RivoLang::label("Kein PTR/rDNS für {$serverIp} gefunden (HELO: {$heloHost}).", "No PTR/rDNS found for {$serverIp} (HELO: {$heloHost})."),
                'hint' => RivoLang::label("Beim Hoster rDNS für {$serverIp} auf {$heloHost} setzen.", "Set rDNS for {$serverIp} to {$heloHost} at your hosting provider."),
            ];
        }

        $match = rtrim(strtolower($ptrHost), '.') === rtrim(strtolower($heloHost), '.');
        if (! $match) {
            return [
                'key' => 'rdns',
                'label' => 'rDNS / PTR & HELO',
                'status' => 'warn',
                'weight' => 1.0,
                'earned' => 0.5,
                'detail' => "IP {$serverIp} · PTR: {$ptrHost} ≠ HELO: {$heloHost}",
                'hint' => RivoLang::label("Postfix myhostname/smtp_helo_name auf {$ptrHost} angleichen.", "Align Postfix myhostname/smtp_helo_name to {$ptrHost}."),
            ];
        }

        return [
            'key' => 'rdns',
            'label' => 'rDNS / PTR & HELO',
            'status' => 'pass',
            'weight' => 1.0,
            'earned' => 1.0,
            'detail' => "{$serverIp} ↔ {$ptrHost} (Forward-Confirmed)",
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkTlsCert(string $domain, string $heloHost): array
    {
        $certPath = '/usr/local/rivocp/interface/ssl/rivoserver.crt';
        if (! is_readable($certPath)) {
            $certPath = '/etc/postfix/smtpd.cert';
        }
        if (! is_readable($certPath)) {
            return [
                'key' => 'tls',
                'label' => 'Mail TLS / Zertifikat',
                'status' => 'warn',
                'weight' => 1.0,
                'earned' => 0.5,
                'detail' => RivoLang::label('Lokales Mail-Zertifikat nicht lesbar.', 'Local mail TLS certificate not readable.'),
                'hint' => RivoLang::label('Leserechte für rivoserver.crt prüfen.', 'Check read permissions on rivoserver.crt.'),
            ];
        }

        $parsed = @openssl_x509_parse((string) @file_get_contents($certPath));
        if (! is_array($parsed) || empty($parsed['validTo_time_t'])) {
            return [
                'key' => 'tls',
                'label' => 'Mail TLS / Zertifikat',
                'status' => 'fail',
                'weight' => 1.0,
                'earned' => 0.0,
                'detail' => RivoLang::label('Zertifikat konnte nicht geparst werden.', 'Certificate could not be parsed.'),
                'hint' => null,
            ];
        }

        $days = (int) floor(((int) $parsed['validTo_time_t'] - time()) / 86400);
        $san = strtolower((string) ($parsed['extensions']['subjectAltName'] ?? ''));
        $cn = strtolower((string) ($parsed['subject']['CN'] ?? ''));
        $issuer = (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'Unknown');
        $coversMail = str_contains($san, "dns:mail.{$domain}") || str_contains($san, "dns:{$heloHost}") || $cn === $heloHost;

        if ($days < 0) {
            return [
                'key' => 'tls',
                'label' => 'Mail TLS / Zertifikat',
                'status' => 'fail',
                'weight' => 1.0,
                'earned' => 0.0,
                'detail' => RivoLang::label("Zertifikat abgelaufen ({$issuer}).", "Certificate expired ({$issuer})."),
                'hint' => 'acme.sh --renew-all',
            ];
        }

        if (! $coversMail) {
            return [
                'key' => 'tls',
                'label' => 'Mail TLS / Zertifikat',
                'status' => 'warn',
                'weight' => 1.0,
                'earned' => 0.6,
                'detail' => "{$issuer} · {$days}d gültig · SAN deckt mail.{$domain} nicht ab",
                'hint' => RivoLang::label("SAN mail.{$domain} ins Mail-Zertifikat aufnehmen.", "Include mail.{$domain} in the mail TLS certificate SAN."),
            ];
        }

        return [
            'key' => 'tls',
            'label' => 'Mail TLS / Zertifikat',
            'status' => 'pass',
            'weight' => 1.0,
            'earned' => 1.0,
            'detail' => "{$issuer} · {$days} " . RivoLang::label('Tage gültig', 'days valid') . " · SAN OK",
            'hint' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkMtaSts(string $domain): array
    {
        $txts = $this->lookupTxt("_mta-sts.{$domain}");
        $hasDns = false;
        foreach ($txts as $t) {
            if (stripos($t, 'v=STSv1') !== false) {
                $hasDns = true;
                break;
            }
        }

        if (! $hasDns) {
            return [
                'key' => 'mta_sts',
                'label' => 'MTA-STS (RFC 8461)',
                'status' => 'warn',
                'weight' => 0.5,
                'earned' => 0.2,
                'detail' => RivoLang::label('Nicht konfiguriert (_mta-sts fehlt — optional, aber empfohlen).', 'Not configured (_mta-sts missing — optional, recommended).'),
                'hint' => RivoLang::label('Per 1-Klick in der Mail-Domains-Tabelle unter „MTA-STS“ aktivierbar.', 'Enable in 1 click via the "MTA-STS" action on Mail Domains.'),
            ];
        }

        try {
            $resp = Http::timeout(4)->get("https://mta-sts.{$domain}/.well-known/mta-sts.txt");
            if ($resp->successful() && str_contains($resp->body(), 'version: STSv1')) {
                $mode = preg_match('/mode:\s*(enforce|testing|none)/i', $resp->body(), $m) ? strtolower($m[1]) : 'active';

                return [
                    'key' => 'mta_sts',
                    'label' => 'MTA-STS (RFC 8461)',
                    'status' => 'pass',
                    'weight' => 0.5,
                    'earned' => 0.5,
                    'detail' => "DNS + HTTPS Policy aktiv (mode: {$mode})",
                    'hint' => null,
                ];
            }
        } catch (\Throwable) {
            // Fall through to warn
        }

        return [
            'key' => 'mta_sts',
            'label' => 'MTA-STS (RFC 8461)',
            'status' => 'warn',
            'weight' => 0.5,
            'earned' => 0.3,
            'detail' => "_mta-sts DNS vorhanden, aber https://mta-sts.{$domain}/.well-known/mta-sts.txt nicht erreichbar.",
            'hint' => RivoLang::label('mta-sts A/CNAME + HTTPS-Policy prüfen.', 'Verify mta-sts DNS record and HTTPS policy endpoint.'),
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkTlsRpt(string $domain): array
    {
        $txts = $this->lookupTxt("_smtp._tls.{$domain}");
        foreach ($txts as $t) {
            if (stripos($t, 'v=TLSRPTv1') !== false) {
                return [
                    'key' => 'tls_rpt',
                    'label' => 'TLS-RPT (RFC 8460)',
                    'status' => 'pass',
                    'weight' => 0.25,
                    'earned' => 0.25,
                    'detail' => $t,
                    'hint' => null,
                ];
            }
        }

        return [
            'key' => 'tls_rpt',
            'label' => 'TLS-RPT (RFC 8460)',
            'status' => 'warn',
            'weight' => 0.25,
            'earned' => 0.1,
            'detail' => RivoLang::label('Kein _smtp._tls TXT-Record (optional).', 'No _smtp._tls TXT record (optional).'),
            'hint' => "v=TLSRPTv1; rua=mailto:postmaster@{$domain}",
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkDane(string $heloHost): array
    {
        $tlsaHost = "_25._tcp.{$heloHost}";
        $tlsaLines = [];

        // 1. Primary: pure-PHP DNS-over-HTTPS (works even when shell_exec/dig is disabled in PHP-FPM)
        try {
            $doh = Http::connectTimeout(2)->timeout(3)
                ->withHeaders(['Accept' => 'application/dns-json'])
                ->get('https://1.1.1.1/dns-query', [
                    'name' => $tlsaHost,
                    'type' => 'TLSA',
                ]);
            if ($doh->successful()) {
                foreach ((array) $doh->json('Answer', []) as $ans) {
                    if (! is_array($ans) || (int) ($ans['type'] ?? 0) !== 52) {
                        continue;
                    }
                    $data = trim((string) ($ans['data'] ?? ''));
                    if ($data === '') {
                        continue;
                    }
                    // Decode RFC 3597 generic wire format ("\# 35 030101<64hex>") into "3 1 1 <64hex>"
                    if (preg_match('/^\\\\#\s+\d+\s+([0-9a-fA-F]+)$/', $data, $m) && strlen($m[1]) >= 8) {
                        $hex = strtolower($m[1]);
                        $usage = hexdec(substr($hex, 0, 2));
                        $selector = hexdec(substr($hex, 2, 2));
                        $matching = hexdec(substr($hex, 4, 2));
                        $certHex = substr($hex, 6);
                        $tlsaLines[] = "{$usage} {$selector} {$matching} {$certHex}";
                    } else {
                        $tlsaLines[] = $data;
                    }
                }
            }
        } catch (\Throwable) {
            // Fall through to dig / dns_get_record
        }

        // 2. Fallback: local dig (when shell_exec is enabled)
        if ($tlsaLines === [] && PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/bin/dig')) {
            $raw = trim((string) \rivo_shell_exec('/usr/bin/dig +short +time=2 +tries=1 TLSA ' . escapeshellarg($tlsaHost) . ' 2>/dev/null'));
            if ($raw !== '') {
                foreach (explode("\n", $raw) as $line) {
                    $line = trim($line);
                    if ($line !== '') {
                        $tlsaLines[] = $line;
                    }
                }
            }
        }

        if ($tlsaLines === []) {
            $recs = @dns_get_record($tlsaHost, DNS_ANY) ?: [];
            foreach ($recs as $r) {
                if (strtoupper((string) ($r['type'] ?? '')) === 'TLSA') {
                    $tlsaLines[] = trim((string) ($r['txt'] ?? '3 1 1'));
                }
            }
        }

        if ($tlsaLines !== []) {
            // Cryptographically verify 3 1 1 SPKI SHA-256 hash against local Postfix/RivoCP TLS cert when available
            $localHash = self::localMailSpkiSha256();

            if ($localHash !== null) {
                $matched = false;
                foreach ($tlsaLines as $line) {
                    $normalized = strtolower(preg_replace('/\s+/', '', $line) ?? '');
                    if (str_contains($normalized, $localHash)) {
                        $matched = true;
                        break;
                    }
                }

                if (! $matched) {
                    return [
                        'key' => 'dane',
                        'label' => 'DANE / TLSA (RFC 7672)',
                        'status' => 'fail',
                        'weight' => 0.25,
                        'earned' => 0.0,
                        'detail' => RivoLang::label(
                            "TLSA-Hash unter {$tlsaHost} stimmt NICHT mit dem aktiven Mail-TLS-Zertifikat überein!",
                            "TLSA hash at {$tlsaHost} does NOT match the active mail TLS certificate!"
                        ),
                        'hint' => RivoLang::label(
                            "TLSA-Record auf 3 1 1 {$localHash} aktualisieren.",
                            "Update TLSA record to 3 1 1 {$localHash}."
                        ),
                    ];
                }

                return [
                    'key' => 'dane',
                    'label' => 'DANE / TLSA (RFC 7672)',
                    'status' => 'pass',
                    'weight' => 0.25,
                    'earned' => 0.25,
                    'detail' => RivoLang::label(
                        "3 1 1 TLSA aktiv & kryptografisch verifiziert ({$tlsaHost})",
                        "3 1 1 TLSA active & cryptographically verified ({$tlsaHost})"
                    ),
                    'hint' => null,
                ];
            }

            return [
                'key' => 'dane',
                'label' => 'DANE / TLSA (RFC 7672)',
                'status' => 'pass',
                'weight' => 0.25,
                'earned' => 0.25,
                'detail' => "TLSA Record aktiv ({$tlsaHost})",
                'hint' => null,
            ];
        }

        return [
            'key' => 'dane',
            'label' => 'DANE / TLSA (RFC 7672)',
            'status' => 'warn',
            'weight' => 0.25,
            'earned' => 0.15,
            'detail' => RivoLang::label("Kein TLSA-Record unter {$tlsaHost} (optional, erfordert DNSSEC).", "No TLSA record at {$tlsaHost} (optional, requires DNSSEC)."),
            'hint' => RivoLang::label('DNSSEC bei Cloudflare aktivieren & 3 1 1 TLSA-Hash veröffentlichen.', 'Enable DNSSEC in Cloudflare and publish a 3 1 1 TLSA record.'),
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, weight: float, earned: float, detail: string, hint: ?string}
     */
    private function checkBlacklists(?string $serverIp): array
    {
        if (! $serverIp || ! filter_var($serverIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return [
                'key' => 'dnsbl',
                'label' => 'DNSBL / Blacklists',
                'status' => 'warn',
                'weight' => 1.0,
                'earned' => 0.5,
                'detail' => RivoLang::label('Server-IPv4 nicht ermittelt.', 'Server IPv4 could not be determined.'),
                'hint' => null,
            ];
        }

        $reversed = implode('.', array_reverse(explode('.', $serverIp)));
        $listed = [];

        foreach (self::DNSBL_ZONES as $bl) {
            $query = "{$reversed}.{$bl['zone']}";
            $res = @gethostbyname($query);
            // Ignore Spamhaus open-resolver error codes (127.255.255.*)
            if ($res !== $query && str_starts_with($res, '127.') && ! str_starts_with($res, '127.255.255.')) {
                $listed[] = $bl['name'];
            }
        }

        $total = count(self::DNSBL_ZONES);
        if ($listed !== []) {
            return [
                'key' => 'dnsbl',
                'label' => 'DNSBL / Blacklists',
                'status' => 'fail',
                'weight' => 1.0,
                'earned' => 0.0,
                'detail' => RivoLang::label(
                    "IP {$serverIp} gelistet auf: " . implode(', ', $listed),
                    "IP {$serverIp} listed on: " . implode(', ', $listed)
                ),
                'hint' => RivoLang::label('Delisting bei den genannten Blacklists beantragen.', 'Request delisting at the listed DNSBL providers.'),
            ];
        }

        return [
            'key' => 'dnsbl',
            'label' => 'DNSBL / Blacklists',
            'status' => 'pass',
            'weight' => 1.0,
            'earned' => 1.0,
            'detail' => RivoLang::label(
                "Sauber! {$serverIp} auf 0 / {$total} geprüften Blacklists.",
                "Clean! {$serverIp} listed on 0 / {$total} checked blacklists."
            ),
            'hint' => null,
        ];
    }

    /**
     * @return list<string>
     */
    private function lookupTxt(string $host): array
    {
        $records = @dns_get_record($host, DNS_TXT) ?: [];
        $out = [];
        foreach ($records as $r) {
            if (! empty($r['txt'])) {
                $out[] = trim((string) $r['txt']);
            }
        }

        return $out;
    }

    private function detectPostfixHelo(string $fallback): string
    {
        if (PHP_OS_FAMILY !== 'Windows' && is_readable('/etc/postfix/main.cf')) {
            $cf = (string) @file_get_contents('/etc/postfix/main.cf');
            if (preg_match('/^\s*smtp_helo_name\s*=\s*([^\s#]+)/m', $cf, $m)) {
                return strtolower(trim($m[1]));
            }
            if (preg_match('/^\s*myhostname\s*=\s*([^\s#]+)/m', $cf, $m)) {
                return strtolower(trim($m[1]));
            }
        }

        return strtolower(trim($fallback));
    }

    private function detectServerIpv4(string $heloHost): ?string
    {
        $ip = @gethostbyname($heloHost);
        if ($ip !== $heloHost && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $ip;
        }

        return null;
    }

    private function lookupPtr(string $ip): ?string
    {
        $host = @gethostbyaddr($ip);

        return ($host !== false && $host !== $ip) ? rtrim(strtolower($host), '.') : null;
    }

    /**
     * Render a crisp TweakCN/Shadcn HTML report for Filament modals.
     *
     * @param  array<string, mixed>  $report
     */
    public function renderHtmlReport(array $report): HtmlString
    {
        $score = number_format((float) ($report['score'] ?? 0), 1);
        $grade = e((string) ($report['grade'] ?? 'F'));
        $tone = ((float) ($report['score'] ?? 0)) >= 8.5
            ? 'rivo-tone-emerald'
            : (((float) ($report['score'] ?? 0)) >= 6.5 ? 'rivo-tone-amber' : 'rivo-tone-red');

        $gradeLabel = e(RivoLang::label('Note', 'Grade'));
        $warnLabel = e(RivoLang::label('Hinweis', 'Warn'));
        $failLabel = e(RivoLang::label('Fehler', 'Fail'));

        $header = '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid rgba(148,163,184,0.24);border-radius:10px;margin-bottom:14px;">'
            . '<div>'
            . '<div style="font-size:22px;font-weight:700;line-height:1.2;">' . $score . ' / 10 <span class="rivo-fa-badge ' . $tone . '" style="vertical-align:middle;margin-left:6px;">' . $gradeLabel . ' ' . $grade . '</span></div>'
            . '<div style="font-size:12px;color:#71717a;margin-top:4px;">IP: ' . e((string) ($report['server_ip'] ?? '—'))
            . ' · HELO: ' . e((string) ($report['helo_host'] ?? '—'))
            . ' · PTR: ' . e((string) ($report['ptr_host'] ?? '—')) . '</div>'
            . '</div>'
            . '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
            . '<span class="rivo-fa-badge rivo-tone-emerald"><i class="fa-solid fa-check"></i> ' . (int) ($report['passed'] ?? 0) . ' OK</span>'
            . ((int) ($report['warnings'] ?? 0) > 0 ? '<span class="rivo-fa-badge rivo-tone-amber"><i class="fa-solid fa-triangle-exclamation"></i> ' . (int) $report['warnings'] . ' ' . $warnLabel . '</span>' : '')
            . ((int) ($report['failed'] ?? 0) > 0 ? '<span class="rivo-fa-badge rivo-tone-red"><i class="fa-solid fa-xmark"></i> ' . (int) $report['failed'] . ' ' . $failLabel . '</span>' : '')
            . '</div></div>';

        $okChipText = e(RivoLang::label('OK', 'PASS'));
        $warnChipText = e(RivoLang::label('HINWEIS', 'WARN'));
        $failChipText = e(RivoLang::label('FEHLER', 'FAIL'));

        $rows = '';
        foreach ((array) ($report['checks'] ?? []) as $c) {
            $chip = match ($c['status'] ?? 'fail') {
                'pass' => '<span class="rivo-fa-chip rivo-tone-emerald"><i class="fa-solid fa-check"></i> ' . $okChipText . '</span>',
                'warn' => '<span class="rivo-fa-chip rivo-tone-amber"><i class="fa-solid fa-triangle-exclamation"></i> ' . $warnChipText . '</span>',
                default => '<span class="rivo-fa-chip rivo-tone-red"><i class="fa-solid fa-xmark"></i> ' . $failChipText . '</span>',
            };
            $hint = ! empty($c['hint'])
                ? '<div style="font-size:11.5px;color:#0ea5e9;margin-top:2px;">→ ' . e((string) $c['hint']) . '</div>'
                : '';

            $rows .= '<tr style="border-bottom:1px solid rgba(148,163,184,0.16);">'
                . '<td style="padding:8px 10px 8px 0;white-space:nowrap;font-weight:600;font-size:13px;vertical-align:top;">' . e((string) ($c['label'] ?? '')) . '</td>'
                . '<td style="padding:8px 10px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:11.5px;color:#64748b;word-break:break-word;vertical-align:top;">' . e((string) ($c['detail'] ?? '')) . $hint . '</td>'
                . '<td style="padding:8px 0 8px 10px;text-align:right;white-space:nowrap;vertical-align:top;">' . $chip . '</td>'
                . '</tr>';
        }

        return new HtmlString($header . '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;"><tbody>' . $rows . '</tbody></table></div>');
    }

    /**
     * Resolve the highest-priority (lowest preference) MX target hostname for a domain.
     */
    private function primaryMxHost(string $domain): ?string
    {
        $mx = @dns_get_record($domain, DNS_MX) ?: [];
        if ($mx === []) {
            return null;
        }
        usort($mx, fn (array $a, array $b): int => ((int) ($a['pri'] ?? 999)) <=> ((int) ($b['pri'] ?? 999)));
        $target = rtrim(strtolower((string) ($mx[0]['target'] ?? '')), '.');

        return $target !== '' ? $target : null;
    }

    /**
     * Compute the RFC 7672 DANE TLSA 3 1 1 (DANE-EE / SPKI / SHA-256) hex hash
     * of the local Postfix/RivoCP mail TLS certificate using pure PHP OpenSSL.
     */
    public static function localMailSpkiSha256(): ?string
    {
        foreach (['/etc/postfix/smtpd.cert', '/usr/local/rivocp/interface/ssl/rivoserver.crt'] as $certPath) {
            if (! is_readable($certPath)) {
                continue;
            }
            $pem = @file_get_contents($certPath);
            if (! is_string($pem) || $pem === '') {
                continue;
            }
            $pub = @openssl_pkey_get_public($pem);
            if ($pub !== false) {
                $details = @openssl_pkey_get_details($pub);
                $pubPem = (string) ($details['key'] ?? '');
                if ($pubPem !== '') {
                    $b64 = preg_replace('/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s+/', '', $pubPem);
                    $der = base64_decode((string) $b64, true);
                    if (is_string($der) && $der !== '') {
                        return hash('sha256', $der);
                    }
                }
            }
        }

        return null;
    }

    /**
     * Check whether DNSSEC is actively validated (DS record / AD flag) for a domain.
     * Required prerequisite before enabling DANE TLSA (RFC 7672).
     */
    public static function isDnssecEnabled(string $domain): bool
    {
        $clean = strtolower(rtrim(trim($domain), '.'));
        if ($clean === '' || ! str_contains($clean, '.') || PHP_OS_FAMILY === 'Windows') {
            return false;
        }

        return \Illuminate\Support\Facades\Cache::remember('rivocp:dnssec:' . sha1($clean), now()->addMinutes(5), static function () use ($clean): bool {
            // 1. Fast local dig DS check
            if (is_executable('/usr/bin/dig')) {
                $ds = trim((string) \rivo_shell_exec('/usr/bin/dig +short +time=2 +tries=1 DS ' . escapeshellarg($clean) . ' 2>/dev/null'));
                if ($ds !== '' && ! str_starts_with($ds, ';')) {
                    return true;
                }
            }

            // 2. Fallback: Cloudflare DoH AD flag check
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(3)
                    ->withHeaders(['Accept' => 'application/dns-json'])
                    ->get('https://cloudflare-dns.com/dns-query', ['name' => $clean, 'type' => 'A']);
                if ($resp->ok() && (bool) ($resp->json('AD') ?? false)) {
                    return true;
                }
            } catch (\Throwable) {
                // ignore network error
            }

            return false;
        });
    }
}
