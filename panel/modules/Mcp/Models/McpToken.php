<?php

namespace RivoCP\Mcp\Models;

use Illuminate\Database\Eloquent\Model;

class McpToken extends Model
{
    protected $table = 'rivo_mcp_tokens';

    protected $fillable = [
        'name',
        'token_prefix',
        'token_hash',
        'scopes',
        'created_by',
        'active',
        'request_count',
        'last_used_at',
        'last_ip',
        'expires_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'scopes' => 'array',
        'request_count' => 'integer',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public const AVAILABLE_SCOPES = [
        'read' => 'Read-Only Overview, Telemetry, Websites, Mail, DNS & Queue',
        'mail' => 'Mail Write Actions (Create Mail Domains)',
        'dns' => 'DNS & Mail DNS Audits',
        'web' => 'Websites & PHP Information',
        'ops' => 'Server Operations & Job Queue Inspection',
    ];

    /**
     * Generate a new scoped Bearer token (plaintext returned once, only SHA-256 hash stored).
     *
     * @param  list<string>  $scopes
     * @return array{model: self, plain_token: string}
     */
    public static function generate(string $name, array $scopes = ['read'], ?string $createdBy = null): array
    {
        $validScopes = array_values(array_intersect(
            array_map('strtolower', $scopes),
            array_keys(self::AVAILABLE_SCOPES)
        ));
        if ($validScopes === []) {
            $validScopes = ['read'];
        }

        $plain = 'rcp_mcp_' . bin2hex(random_bytes(24));
        $prefix = substr($plain, 0, 16);
        $hash = hash('sha256', $plain);

        $model = self::query()->create([
            'name' => mb_substr(trim($name) ?: 'MCP Client', 0, 120),
            'token_prefix' => $prefix,
            'token_hash' => $hash,
            'scopes' => $validScopes,
            'created_by' => $createdBy,
            'active' => 'y',
            'request_count' => 0,
        ]);

        return ['model' => $model, 'plain_token' => $plain];
    }

    public static function verifyBearer(?string $bearerToken): ?self
    {
        $raw = trim((string) $bearerToken);
        if ($raw === '' || ! str_starts_with($raw, 'rcp_mcp_')) {
            return null;
        }

        $hash = hash('sha256', $raw);
        $token = self::query()
            ->where('token_hash', $hash)
            ->where('active', 'y')
            ->first();

        if (! $token) {
            return null;
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            return null;
        }

        return $token;
    }

    /**
     * @param  list<string>  $requiredAnyOf
     */
    public function hasAnyScope(array $requiredAnyOf): bool
    {
        $granted = array_map('strtolower', (array) ($this->scopes ?? []));
        foreach ($requiredAnyOf as $scope) {
            if (in_array(strtolower($scope), $granted, true)) {
                return true;
            }
        }

        return false;
    }

    public function recordUsage(?string $ip): void
    {
        $this->increment('request_count');
        $this->forceFill([
            'last_used_at' => now(),
            'last_ip' => $ip ? mb_substr($ip, 0, 45) : null,
        ])->saveQuietly();
    }
}
