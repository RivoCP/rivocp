<?php

namespace App\Services;

use App\Models\MailDomain;
use App\Models\WebDomain;

class SystemDiagnosticsService
{
    /**
     * Comprehensive 1-click server configuration & health check.
     *
     * @return array<int, array{check: string, status: string, detail: string, hint: string}>
     */
    public static function runServerSelfCheck(): array
    {
        $checks = [];

        // 1. Go Agent (rivocpd)
        $agentActive = self::systemdActive('rivocpd');
        $checks[] = [
            'check' => 'RivoCP Go Agent (rivocpd)',
            'status' => $agentActive ? 'ok' : 'fail',
            'detail' => $agentActive ? 'Daemon läuft aktiv (Echtzeit-Provisionierung)' : 'rivocpd ist nicht aktiv',
            'hint' => $agentActive ? '' : 'systemctl restart rivocpd',
        ];

        // 2. Webserver (NGINX / Caddy / Apache2)
        $webServices = array_filter(['nginx', 'caddy', 'apache2'], static fn (string $s): bool => self::systemdActive($s));
        $checks[] = [
            'check' => 'Webserver (NGINX / Caddy / Apache2)',
            'status' => $webServices !== [] ? 'ok' : 'fail',
            'detail' => $webServices !== [] ? 'Aktiv: ' . implode(', ', $webServices) : 'Kein Webserver aktiv erkannt',
            'hint' => $webServices !== [] ? '' : 'Webserver unter Server konfigurieren → Web & SSL prüfen',
        ];

        // 3. Database Engine (MariaDB / MySQL)
        $dbOk = self::systemdActive('mariadb') || self::systemdActive('mysql');
        $checks[] = [
            'check' => 'Datenbank-Engine (MariaDB)',
            'status' => $dbOk ? 'ok' : 'fail',
            'detail' => $dbOk ? 'MariaDB / MySQL läuft' : 'MariaDB-Dienst nicht aktiv',
            'hint' => $dbOk ? '' : 'systemctl restart mariadb',
        ];

        // 4. Mail Stack (Postfix + Dovecot + Rspamd)
        $mailUp = array_filter(['postfix', 'dovecot', 'rspamd'], static fn (string $s): bool => self::systemdActive($s));
        $checks[] = [
            'check' => 'Mail-Stack (Postfix / Dovecot / Rspamd)',
            'status' => count($mailUp) === 3 ? 'ok' : (count($mailUp) > 0 ? 'warn' : 'warn'),
            'detail' => count($mailUp) > 0 ? 'Aktiv: ' . implode(', ', $mailUp) : 'Kein lokaler Mail-Stack aktiv',
            'hint' => count($mailUp) === 3 ? '' : 'Fehlende Mail-Dienste bei Bedarf starten',
        ];

        // 5. Disk Usage (/)
        $free = @disk_free_space('/') ?: 0;
        $total = @disk_total_space('/') ?: 1;
        $usedPct = (int) round((1 - ($free / $total)) * 100);
        $freeGb = round($free / (1024 * 1024 * 1024), 1);
        $checks[] = [
            'check' => 'Speicherplatz (/)',
            'status' => $usedPct >= 90 ? 'fail' : ($usedPct >= 80 ? 'warn' : 'ok'),
            'detail' => "{$usedPct}% belegt ({$freeGb} GB frei)",
            'hint' => $usedPct >= 80 ? 'Alte Backups, Logs oder Docker-Images bereinigen' : '',
        ];

        // 6. Expiring SSL Certificates (< 14 days)
        $expiring = self::findExpiringCerts(14);
        $checks[] = [
            'check' => 'SSL/TLS-Zertifikate (Ablauf < 14 Tage)',
            'status' => $expiring === [] ? 'ok' : 'warn',
            'detail' => $expiring === [] ? 'Alle geprüften Zertifikate sind > 14 Tage gültig' : count($expiring) . ' Zertifikat(e) laufen bald ab: ' . implode(', ', array_slice($expiring, 0, 4)),
            'hint' => $expiring === [] ? '' : 'ACME-Renewal / Caddy Auto-HTTPS prüfen',
        ];

        // 7. Firewall (UFW)
        $fw = SystemInspectorService::firewallStatus();
        $fwDetail = 'UFW ist nicht aktiv';
        if ($fw['active']) {
            $ruleCount = count($fw['rules']);
            $fwDetail = $ruleCount > 0 ? "UFW aktiv ({$ruleCount} Regeln)" : 'UFW aktiv (Dienst läuft)';
        }
        $checks[] = [
            'check' => 'Firewall (UFW / nftables)',
            'status' => $fw['active'] ? 'ok' : 'warn',
            'detail' => $fwDetail,
            'hint' => $fw['active'] ? '' : 'Regeln im Tab Firewall & SSH prüfen und UFW aktivieren',
        ];

        return $checks;
    }

    /**
     * Bulk health validation across all hosted Web & Mail domains.
     *
     * @return array<int, array{domain: string, type: string, dns_ok: bool, docroot_ok: bool, ssl_status: string, overall: string, note: string}>
     */
    public static function validateAllDomains(): array
    {
        $results = [];

        try {
            $webDomains = WebDomain::query()->where('active', 'y')->orderBy('domain')->limit(100)->get();
            foreach ($webDomains as $wd) {
                $dom = (string) $wd->domain;
                $dnsOk = PHP_OS_FAMILY === 'Windows' ? true : (count(@dns_get_record($dom, DNS_A | DNS_AAAA) ?: []) > 0);
                $docRoot = (string) ($wd->document_root ?? '');
                $docOk = PHP_OS_FAMILY === 'Windows' ? true : ($docRoot !== '' && is_dir($docRoot));
                $sslEnabled = ($wd->ssl ?? 'n') === 'y' || ($wd->ssl_letsencrypt ?? 'n') === 'y';
                $sslStatus = $sslEnabled ? 'Aktiv' : 'Aus';

                $issues = [];
                if (! $dnsOk) {
                    $issues[] = 'Kein A/AAAA-Record';
                }
                if (! $docOk) {
                    $issues[] = 'DocumentRoot fehlt';
                }
                if (! $sslEnabled) {
                    $issues[] = 'Kein SSL aktiviert';
                }

                $results[] = [
                    'domain' => $dom,
                    'type' => 'Website',
                    'dns_ok' => $dnsOk,
                    'docroot_ok' => $docOk,
                    'ssl_status' => $sslStatus,
                    'overall' => (! $dnsOk || ! $docOk) ? 'fail' : ($issues !== [] ? 'warn' : 'ok'),
                    'note' => $issues !== [] ? implode(' · ', $issues) : 'Alles in Ordnung',
                ];
            }
        } catch (\Throwable) {
            // ignore in unit tests without table
        }

        try {
            $mailDomains = MailDomain::query()->where('active', 'y')->orderBy('domain')->limit(100)->get();
            foreach ($mailDomains as $md) {
                $dom = (string) $md->domain;
                $mxOk = PHP_OS_FAMILY === 'Windows' ? true : (count(@dns_get_record($dom, DNS_MX) ?: []) > 0);
                $dkimActive = ($md->dkim ?? 'n') === 'y';
                $issues = [];
                if (! $mxOk) {
                    $issues[] = 'Kein MX-Record';
                }
                if (! $dkimActive) {
                    $issues[] = 'DKIM nicht aktiv';
                }

                $results[] = [
                    'domain' => $dom,
                    'type' => 'E-Mail',
                    'dns_ok' => $mxOk,
                    'docroot_ok' => true,
                    'ssl_status' => $dkimActive ? 'DKIM aktiv' : 'DKIM aus',
                    'overall' => ! $mxOk ? 'fail' : ($issues !== [] ? 'warn' : 'ok'),
                    'note' => $issues !== [] ? implode(' · ', $issues) : 'MX & DKIM aktiv',
                ];
            }
        } catch (\Throwable) {
            // ignore
        }

        return $results;
    }

    private static function systemdActive(string $unit): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return trim((string) \rivo_shell_exec('systemctl is-active ' . escapeshellarg($unit) . ' 2>/dev/null')) === 'active';
    }

    /**
     * @return list<string>
     */
    private static function findExpiringCerts(int $days): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }
        $expiring = [];
        $threshold = time() + ($days * 86400);
        foreach (glob('/etc/letsencrypt/live/*/cert.pem') ?: [] as $certFile) {
            $raw = @file_get_contents($certFile);
            if (! is_string($raw)) {
                continue;
            }
            $parsed = @openssl_x509_parse($raw);
            if (is_array($parsed) && isset($parsed['validTo_time_t']) && (int) $parsed['validTo_time_t'] < $threshold) {
                $expiring[] = basename(dirname($certFile));
            }
        }

        return $expiring;
    }
}
