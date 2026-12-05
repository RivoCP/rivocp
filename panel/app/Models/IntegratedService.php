<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class IntegratedService extends Model
{
    protected $table = 'rivo_integrated_services';

    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'service_key',
        'base_url',
        'sso_secret_encrypted',
        'enabled',
        'embed_in_panel',
        'config_json',
    ];

    protected $hidden = [
        'sso_secret_encrypted',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'config_json' => 'array',
    ];

    public function setPlainSecret(string $plain): void
    {
        $this->sso_secret_encrypted = $plain !== '' ? Crypt::encryptString($plain) : null;
    }

    public function getDecryptedSecret(): string
    {
        if (empty($this->sso_secret_encrypted)) {
            return '';
        }

        try {
            return Crypt::decryptString((string) $this->sso_secret_encrypted);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function forService(string $serviceKey, int $serverId = 1): ?self
    {
        return static::query()
            ->where('service_key', $serviceKey)
            ->where('server_id', $serverId)
            ->first()
            ?? static::query()->where('service_key', $serviceKey)->first();
    }
}
