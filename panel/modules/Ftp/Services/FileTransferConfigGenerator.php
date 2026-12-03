<?php

namespace RivoCP\Ftp\Services;

use RivoCP\Ftp\Models\FileTransferAccount;

/**
 * Generates modern Pure-FTPd (FTPS TLS=2) and OpenSSH internal-sftp Chroot
 * configurations with optional shared TLS certificates from the Certificates module.
 */
class FileTransferConfigGenerator
{
    /**
     * @return array{
     *   protocol: string,
     *   host: string,
     *   uris: array<string, string>,
     *   pureftpd_config: ?string,
     *   openssh_sftp_block: ?string
     * }
     */
    public function describe(FileTransferAccount $account): array
    {
        $host = $account->server?->server_name ?: '127.0.0.1';
        $user = (string) $account->username;
        $protocol = (string) ($account->protocol ?: 'sftp');
        $uris = [];
        $pureftpd = null;
        $openssh = null;

        if (in_array($protocol, ['ftps', 'both'], true)) {
            $tlsMode = $account->require_tls === 'y' ? 2 : 1;
            $cert = $account->certificate;
            $certFile = $cert?->fullchain_path ?: '/etc/ssl/private/pure-ftpd.pem';
            $keyFile = $cert?->key_path ?: '/etc/ssl/private/pure-ftpd-key.pem';

            $uris['ftps'] = ($account->require_tls === 'y' ? 'ftps' : 'ftp') . "://{$user}@{$host}:21";

            $lines = [
                "# Pure-FTPd FTPS settings for {$user}",
                "TLS={$tlsMode}  # 2 = Force TLS 1.2/1.3 (no plaintext FTP)",
                "TLSCipherSuite=HIGH:!aNULL:!MD5:!3DES",
                "CertFile={$certFile}",
                "KeyFile={$keyFile}",
                "ChrootEveryone=yes",
                "PassivePortRange=40110 40210",
            ];
            if ((int) $account->ul_bandwidth_kb > 0) {
                $lines[] = "UserUploadBandwidth={$account->ul_bandwidth_kb}KB/s";
            }
            if ((int) $account->dl_bandwidth_kb > 0) {
                $lines[] = "UserDownloadBandwidth={$account->dl_bandwidth_kb}KB/s";
            }
            $pureftpd = implode("\n", $lines) . "\n";
        }

        if (in_array($protocol, ['sftp', 'both'], true)) {
            $uris['sftp'] = "sftp://{$user}@{$host}:22";
            $pwAuth = $account->password_auth_enabled === 'y' ? 'yes' : 'no';

            $lines = [
                "Match User {$user}",
                "    ChrootDirectory {$account->chroot_dir}",
                "    ForceCommand internal-sftp",
                "    AllowTcpForwarding no",
                "    X11Forwarding no",
                "    PermitTTY no",
                "    PasswordAuthentication {$pwAuth}",
                "    PubkeyAuthentication yes",
            ];
            $openssh = implode("\n", $lines) . "\n";
        }

        return [
            'protocol' => $protocol,
            'host' => $host,
            'uris' => $uris,
            'pureftpd_config' => $pureftpd,
            'openssh_sftp_block' => $openssh,
        ];
    }
}
