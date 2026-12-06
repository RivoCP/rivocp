<?php

namespace RivoCP\Certificates\Services;

use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;

/**
 * Discovers real X.509 certificates already installed on the local server
 * (Website Let's Encrypt certs, /etc/ssl/rivocp/*.crt, and the central panel/mail cert)
 * and synchronizes them into `rivo_certificates`.
 */
class CertificateDiscoveryService
{
    /**
     * @return int Number of certificates synced/updated
     */
    public function syncFromServer(int $serverId = 1): int
    {
        if (PHP_OS_FAMILY === 'Windows' || ! Schema::hasTable('rivo_certificates')) {
            return 0;
        }

        $candidates = [];

        // 1. Website SSL certs
        foreach (glob('/var/www/clients/*/*/ssl/*.crt') ?: [] as $path) {
            $base = basename($path);
            if (str_ends_with($base, '-bundle.crt') || str_ends_with($base, '.ca.crt')) {
                continue;
            }
            $candidates[$path] = ['web' => 'y', 'mail' => 'n', 'ftp' => 'n'];
        }

        // 2. Service SSL certs (e.g. webftp.<domain>)
        foreach (glob('/etc/ssl/rivocp/*.crt') ?: [] as $path) {
            $candidates[$path] = ['web' => 'y', 'mail' => 'n', 'ftp' => 'n'];
        }

        // 3. Central RivoCP Panel / Mail / FTP cert
        $centralCert = '/usr/local/rivocp/interface/ssl/rivoserver.crt';
        if (is_file($centralCert)) {
            $candidates[$centralCert] = ['web' => 'y', 'mail' => 'y', 'ftp' => 'y'];
        }

        $synced = 0;

        foreach ($candidates as $certPath => $bindings) {
            if (! is_readable($certPath)) {
                continue;
            }

            $pem = @file_get_contents($certPath);
            if (! is_string($pem) || ! str_contains($pem, 'BEGIN CERTIFICATE')) {
                continue;
            }

            $parsed = @openssl_x509_parse($pem);
            if (! is_array($parsed)) {
                continue;
            }

            $cn = strtolower(trim((string) ($parsed['subject']['CN'] ?? '')));
            if ($cn === '' || $cn === 'localhost') {
                continue;
            }

            $issuerOrg = strtolower((string) ($parsed['issuer']['O'] ?? ''));
            $issuerCn = strtolower((string) ($parsed['issuer']['CN'] ?? ''));
            $provider = (str_contains($issuerOrg, "let's encrypt") || str_contains($issuerCn, 'r10') || str_contains($issuerCn, 'r11') || str_contains($issuerCn, 'e5') || str_contains($issuerCn, 'e6') || str_contains($issuerCn, 'ye'))
                ? 'letsencrypt'
                : (str_contains($issuerOrg, 'zerossl') ? 'zerossl' : 'custom');

            $validFrom = isset($parsed['validFrom_time_t']) ? date('Y-m-d H:i:s', (int) $parsed['validFrom_time_t']) : null;
            $validToTs = (int) ($parsed['validTo_time_t'] ?? 0);
            $validTo = $validToTs > 0 ? date('Y-m-d H:i:s', $validToTs) : null;

            $daysLeft = $validToTs > 0 ? (int) floor(($validToTs - time()) / 86400) : 0;
            $status = match (true) {
                $validToTs <= 0 => 'pending',
                $daysLeft <= 0 => 'expired',
                $daysLeft <= 14 => 'expiring',
                default => 'issued',
            };

            $sanRaw = (string) ($parsed['extensions']['subjectAltName'] ?? '');
            $sans = [];
            if ($sanRaw !== '' && preg_match_all('/DNS:([^,\s]+)/i', $sanRaw, $m)) {
                $sans = array_values(array_unique(array_map('strtolower', $m[1])));
            }

            $keyType = 'ec-256';
            $pubKey = @openssl_pkey_get_public($pem);
            if ($pubKey !== false) {
                $details = @openssl_pkey_get_details($pubKey);
                if (is_array($details)) {
                    $bits = (int) ($details['bits'] ?? 256);
                    if (($details['type'] ?? null) === OPENSSL_KEYTYPE_RSA) {
                        $keyType = $bits >= 4096 ? 'rsa-4096' : 'rsa-2048';
                    } else {
                        $keyType = $bits >= 384 ? 'ec-384' : 'ec-256';
                    }
                }
            }

            $keyPath = preg_replace('/\.crt$/', '.key', $certPath);

            Certificate::withoutGlobalScopes()->updateOrCreate(
                [
                    'server_id' => $serverId,
                    'domain' => $cn,
                ],
                [
                    'sys_userid' => 1,
                    'sys_groupid' => 1,
                    'san_domains' => implode(', ', $sans),
                    'acme_provider' => $provider,
                    'challenge_type' => 'http-01',
                    'key_type' => $keyType,
                    'bind_web' => $bindings['web'],
                    'bind_mail' => $bindings['mail'],
                    'bind_ftp' => $bindings['ftp'],
                    'auto_renew' => $provider === 'letsencrypt' ? 'y' : 'n',
                    'status' => $status,
                    'cert_path' => $certPath,
                    'key_path' => is_file((string) $keyPath) ? $keyPath : null,
                    'fullchain_path' => $certPath,
                    'issued_at' => $validFrom,
                    'expires_at' => $validTo,
                ]
            );

            $synced++;
        }

        return $synced;
    }
}
