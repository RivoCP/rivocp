<?php

namespace RivoCP\Dns\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class DnsProvider extends Model
{
    use BelongsToRivoTenant;

    protected $table = 'rivo_dns_providers';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['api_token_enc'];

    /**
     * Encrypt and store an API token at rest (never stored in plaintext).
     */
    public function setPlainToken(string $token): void
    {
        $this->api_token_enc = $token !== '' ? Crypt::encryptString($token) : null;
    }

    /**
     * Backwards-compatible mutator for forms/callers assigning `plain_api_token`.
     */
    public function setPlainApiTokenAttribute(?string $token): void
    {
        $trimmed = trim((string) $token);
        if ($trimmed !== '') {
            $this->setPlainToken($trimmed);
        }
    }

    public function decryptedToken(): string
    {
        if (empty($this->api_token_enc)) {
            return '';
        }

        try {
            return Crypt::decryptString((string) $this->api_token_enc);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Corresponding acme.sh DNS-01 hook plugin name for this provider.
     */
    public function acmeShDnsHook(): ?string
    {
        return match ($this->driver) {
            'cloudflare' => 'dns_cf',
            'powerdns' => 'dns_pdns',
            'bind9' => 'dns_nsupdate',
            default => null,
        };
    }
}
