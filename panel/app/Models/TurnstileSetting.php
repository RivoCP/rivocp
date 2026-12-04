<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class TurnstileSetting extends Model
{
    protected $table = 'rivo_turnstile_settings';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public const CREATED_AT = null;

    protected $fillable = [
        'id',
        'enabled',
        'site_key',
        'secret_key_encrypted',
        'allowed_hostnames',
        'theme',
        'mode',
        'updated_by',
        'updated_at',
    ];

    protected $hidden = [
        'secret_key_encrypted',
    ];

    public function setSecretKey(string $plain): void
    {
        $this->secret_key_encrypted = $plain !== '' ? Crypt::encryptString($plain) : null;
    }

    public function getSecretKey(): string
    {
        if (empty($this->secret_key_encrypted)) {
            return '';
        }

        return Crypt::decryptString($this->secret_key_encrypted);
    }
}
