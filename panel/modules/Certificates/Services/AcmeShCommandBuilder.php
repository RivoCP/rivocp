<?php

namespace RivoCP\Certificates\Services;

use RivoCP\Certificates\Models\Certificate;

/**
 * Generates shell-safe acme.sh issue & install-cert commands compatible with
 * Let's Encrypt, ZeroSSL, Buypass, HTTP-01, DNS-01 (Cloudflare/etc.), and
 * shared multi-service reload hooks (Apache/NGINX, Postfix, Dovecot, Pure-FTPd).
 */
class AcmeShCommandBuilder
{
    public const ACME_SH_BIN = '/root/.acme.sh/acme.sh';
    public const WEBROOT = '/usr/local/ispconfig/interface/acme';
    public const CERT_STORE = '/etc/rivocp/certs';

    /**
     * Build the shell-safe acme.sh --issue command for a certificate record.
     */
    public function issueCommand(Certificate $cert): string
    {
        $args = [self::ACME_SH_BIN, '--issue'];

        $server = match ($cert->acme_provider) {
            'zerossl' => 'zerossl',
            'buypass' => 'buypass',
            'google' => 'google',
            default => 'letsencrypt',
        };
        $args[] = '--server ' . escapeshellarg($server);

        // Primary domain + SANs (e.g. mail.example.com, ftp.example.com, www.example.com)
        $args[] = '-d ' . escapeshellarg((string) $cert->domain);
        foreach ($cert->sanList() as $san) {
            if ($san !== $cert->domain) {
                $args[] = '-d ' . escapeshellarg($san);
            }
        }

        // Key algorithm (ECDSA ec-256 default, ec-384, or rsa-4096)
        $keyLength = match ($cert->key_type) {
            'ec-384' => 'ec-384',
            'rsa-4096' => '4096',
            default => 'ec-256',
        };
        $args[] = '--keylength ' . escapeshellarg($keyLength);

        if ($cert->challenge_type === 'dns-01' && ! empty($cert->dns_provider)) {
            $args[] = '--dns ' . escapeshellarg((string) $cert->dns_provider);
        } else {
            $args[] = '-w ' . escapeshellarg(self::WEBROOT);
        }

        return implode(' ', $args);
    }

    /**
     * Build the shell-safe acme.sh --install-cert command with shared reload hooks
     * for all bound services (Web, Mail, FTP).
     */
    public function installCommand(Certificate $cert): string
    {
        $safeDomain = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $cert->domain);
        $baseDir = self::CERT_STORE . '/' . $safeDomain;

        $keyPath = $cert->key_path ?: "{$baseDir}/privkey.pem";
        $fullchainPath = $cert->fullchain_path ?: "{$baseDir}/fullchain.pem";
        $certPath = $cert->cert_path ?: "{$baseDir}/cert.pem";

        $reloadCmds = [];
        if ($cert->bind_web === 'y') {
            $reloadCmds[] = '(systemctl reload nginx 2>/dev/null || systemctl reload apache2 2>/dev/null || true)';
        }
        if ($cert->bind_mail === 'y') {
            $reloadCmds[] = '(systemctl reload postfix 2>/dev/null || true) && (systemctl reload dovecot 2>/dev/null || true)';
        }
        if ($cert->bind_ftp === 'y') {
            $reloadCmds[] = '(systemctl reload pure-ftpd-mysql 2>/dev/null || systemctl reload pure-ftpd 2>/dev/null || true)';
        }

        $reload = ! empty($reloadCmds) ? implode(' && ', $reloadCmds) : 'true';
        $eccFlag = str_starts_with((string) $cert->key_type, 'ec-') ? ' --ecc' : '';

        return implode(' ', [
            self::ACME_SH_BIN,
            '--install-cert' . $eccFlag,
            '-d ' . escapeshellarg((string) $cert->domain),
            '--key-file ' . escapeshellarg($keyPath),
            '--cert-file ' . escapeshellarg($certPath),
            '--fullchain-file ' . escapeshellarg($fullchainPath),
            '--reloadcmd ' . escapeshellarg($reload),
        ]);
    }

    /**
     * Format a DANE TLSA 3 1 1 record value (RFC 6698) for SMTP port 25.
     *
     * @return array{name: string, type: string, data: string, ttl: int}|null
     */
    public function daneTlsaRecord(Certificate $cert, int $port = 25): ?array
    {
        if (empty($cert->tlsa_spki_sha256)) {
            return null;
        }

        $host = rtrim(strtolower((string) $cert->domain), '.');

        return [
            'name' => "_{$port}._tcp.{$host}.",
            'type' => 'TLSA',
            'data' => '3 1 1 ' . strtolower((string) $cert->tlsa_spki_sha256),
            'ttl' => 3600,
        ];
    }
}
