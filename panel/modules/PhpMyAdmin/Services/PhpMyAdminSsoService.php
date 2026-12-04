<?php

namespace RivoCP\PhpMyAdmin\Services;

use App\Models\RivoUser;
use App\Models\WebDatabase;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminSsoToken;
use RuntimeException;

/**
 * Issues short-lived, single-use, HMAC-SHA256 signed phpMyAdmin SSO launch URLs
 * strictly scoped to the authenticated user's tenant database.
 */
class PhpMyAdminSsoService
{
    /**
     * @return array{launch_url: string, expires_at: string, instance_id: int, database_name: string}
     */
    public function issueForDatabase(WebDatabase $database, RivoUser $user, ?string $ipAddress = null): array
    {
        $instance = PhpMyAdminInstance::query()
            ->where('active', 'y')
            ->where(function ($q) use ($database) {
                $q->where('server_id', (int) $database->server_id)
                    ->orWhere('server_id', 1);
            })
            ->orderByRaw('CASE WHEN server_id = ? THEN 0 ELSE 1 END', [(int) $database->server_id])
            ->first();

        if (! $instance) {
            throw new RuntimeException('No active phpMyAdmin instance configured for this server. Configure one under Database -> phpMyAdmin Instances.');
        }

        if ($instance->sso_enabled !== 'y') {
            return [
                'launch_url' => rtrim($instance->public_url, '/') . '/',
                'expires_at' => now()->addMinutes(5)->toIso8601String(),
                'instance_id' => (int) $instance->instance_id,
                'database_name' => (string) $database->database_name,
            ];
        }

        $ttl = max(15, min(300, (int) ($instance->sso_token_ttl ?: 60)));
        $expiresAt = now()->addSeconds($ttl);
        $rawToken = bin2hex(random_bytes(32));
        $dbUsername = (string) ($database->database_user ?? $database->database_name);

        PhpMyAdminSsoToken::query()->create([
            'instance_id' => (int) $instance->instance_id,
            'database_id' => (int) $database->database_id,
            'database_name' => (string) $database->database_name,
            'db_username' => $dbUsername,
            'rivo_user_id' => (int) $user->userid,
            'sys_groupid' => (int) ($database->sys_groupid ?? 0),
            'token_hash' => hash('sha256', $rawToken),
            'ip_address' => $ipAddress,
            'expires_at' => $expiresAt,
            'created_at' => now(),
        ]);

        $payload = json_encode([
            'jti' => $rawToken,
            'db_name' => (string) $database->database_name,
            'db_user' => $dbUsername,
            'uid' => (int) $user->userid,
            'exp' => $expiresAt->timestamp,
        ], JSON_THROW_ON_ERROR);

        $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payloadB64, $instance->getSsoSecret());

        $endpoint = rtrim($instance->public_url, '/') . '/' . ltrim($instance->sso_endpoint_path ?: '/rivocp-signon.php', '/');
        $launchUrl = $endpoint . '?p=' . rawurlencode($payloadB64) . '&s=' . rawurlencode($sig);

        return [
            'launch_url' => $launchUrl,
            'expires_at' => $expiresAt->toIso8601String(),
            'instance_id' => (int) $instance->instance_id,
            'database_name' => (string) $database->database_name,
        ];
    }
}
