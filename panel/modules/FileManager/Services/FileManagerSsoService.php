<?php

namespace RivoCP\FileManager\Services;

use App\Models\RivoUser;
use App\Models\WebDomain;
use RivoCP\FileManager\Models\FileManagerInstance;
use RivoCP\FileManager\Models\FileManagerSsoToken;
use RuntimeException;

/**
 * Issues short-lived, single-use, HMAC-SHA256 signed FileGator v8 SSO launch URLs
 * locked strictly to the website's chrooted document root.
 */
class FileManagerSsoService
{
    /**
     * @return array{launch_url: string, expires_at: string, instance_id: int, domain: string, chroot_path: string}
     */
    public function issueForDomain(WebDomain $domain, RivoUser $user, ?string $ipAddress = null): array
    {
        $instance = FileManagerInstance::query()
            ->where('active', 'y')
            ->where(function ($q) use ($domain) {
                $q->where('server_id', (int) $domain->server_id)
                    ->orWhere('server_id', 1);
            })
            ->orderByRaw('CASE WHEN server_id = ? THEN 0 ELSE 1 END', [(int) $domain->server_id])
            ->first();

        if (! $instance) {
            throw new RuntimeException('No active FileGator v8 instance configured for this server. Configure one under Files & Storage -> File Manager (FileGator v8).');
        }

        $baseChroot = rtrim($instance->base_chroot_path ?: '/var/www/clients', '/');
        $docRoot = rtrim((string) ($domain->document_root ?: ($baseChroot . '/client' . (int) $domain->sys_groupid . '/web' . (int) $domain->domain_id)), '/');

        // Strict path-traversal & chroot containment check
        if (str_contains($docRoot, '..') || ! str_starts_with($docRoot, $baseChroot . '/')) {
            throw new RuntimeException('Website document root is outside the configured FileGator chroot boundary.');
        }

        $ttl = max(15, min(300, (int) ($instance->sso_token_ttl ?: 60)));
        $expiresAt = now()->addSeconds($ttl);
        $rawToken = bin2hex(random_bytes(32));
        $systemUser = (string) ($domain->system_user ?: ('web' . (int) $domain->domain_id));

        FileManagerSsoToken::query()->create([
            'instance_id' => (int) $instance->instance_id,
            'domain_id' => (int) $domain->domain_id,
            'domain' => (string) $domain->domain,
            'chroot_path' => $docRoot,
            'system_user' => $systemUser,
            'rivo_user_id' => (int) $user->userid,
            'sys_groupid' => (int) ($domain->sys_groupid ?? 0),
            'token_hash' => hash('sha256', $rawToken),
            'ip_address' => $ipAddress,
            'expires_at' => $expiresAt,
            'created_at' => now(),
        ]);

        $payload = json_encode([
            'jti' => $rawToken,
            'domain' => (string) $domain->domain,
            'chroot' => $docRoot,
            'user' => $systemUser,
            'uid' => (int) $user->userid,
            'exp' => $expiresAt->timestamp,
        ], JSON_THROW_ON_ERROR);

        $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payloadB64, $instance->getSsoSecret());

        $endpoint = rtrim($instance->public_url, '/') . '/' . ltrim($instance->sso_endpoint_path ?: '/?r=/rivocp-sso', '/');
        $sep = str_contains($endpoint, '?') ? '&' : '?';
        $launchUrl = $endpoint . $sep . 'p=' . rawurlencode($payloadB64) . '&s=' . rawurlencode($sig);

        return [
            'launch_url' => $launchUrl,
            'expires_at' => $expiresAt->toIso8601String(),
            'instance_id' => (int) $instance->instance_id,
            'domain' => (string) $domain->domain,
            'chroot_path' => $docRoot,
        ];
    }
}
