<?php

namespace RivoCP\PhpMyAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PhpMyAdminInstance extends Model
{
    protected $table = 'rivo_phpmyadmin_instances';

    protected $primaryKey = 'instance_id';

    protected $fillable = [
        'server_id',
        'name',
        'public_url',
        'install_path',
        'db_host',
        'db_port',
        'auth_type',
        'sso_enabled',
        'sso_token_ttl',
        'sso_endpoint_path',
        'blowfish_secret_encrypted',
        'sso_secret_encrypted',
        'allow_root_login',
        'allow_no_password',
        'force_ssl',
        'hide_system_databases',
        'ip_allowlist',
        'max_upload_mb',
        'session_timeout_seconds',
        'active',
    ];

    protected $hidden = [
        'blowfish_secret_encrypted',
        'sso_secret_encrypted',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'db_port' => 'integer',
        'sso_token_ttl' => 'integer',
        'max_upload_mb' => 'integer',
        'session_timeout_seconds' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $instance): void {
            if (empty($instance->blowfish_secret_encrypted)) {
                $instance->setBlowfishSecret(bin2hex(random_bytes(16)));
            }
            if (empty($instance->sso_secret_encrypted)) {
                $instance->setSsoSecret(bin2hex(random_bytes(32)));
            }
        });
    }

    public function setBlowfishSecret(string $plain): void
    {
        $this->blowfish_secret_encrypted = Crypt::encryptString($plain);
    }

    public function getBlowfishSecret(): string
    {
        if (empty($this->blowfish_secret_encrypted)) {
            return '';
        }

        return Crypt::decryptString($this->blowfish_secret_encrypted);
    }

    public function setSsoSecret(string $plain): void
    {
        $this->sso_secret_encrypted = Crypt::encryptString($plain);
    }

    public function getSsoSecret(): string
    {
        if (empty($this->sso_secret_encrypted)) {
            return '';
        }

        return Crypt::decryptString($this->sso_secret_encrypted);
    }

    public function rotateSecrets(): void
    {
        $this->setBlowfishSecret(bin2hex(random_bytes(16)));
        $this->setSsoSecret(bin2hex(random_bytes(32)));
        $this->save();
    }
}
