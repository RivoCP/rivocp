<?php

namespace RivoCP\FileManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class FileManagerInstance extends Model
{
    protected $table = 'rivo_filemanager_instances';

    protected $primaryKey = 'instance_id';

    protected $fillable = [
        'server_id',
        'name',
        'public_url',
        'install_path',
        'filegator_version',
        'base_chroot_path',
        'sso_enabled',
        'sso_token_ttl',
        'sso_endpoint_path',
        'sso_secret_encrypted',
        'allow_upload',
        'allow_download',
        'allow_archive',
        'allow_chmod',
        'max_upload_mb',
        'blocked_extensions',
        'ip_allowlist',
        'force_ssl',
        'active',
    ];

    protected $hidden = [
        'sso_secret_encrypted',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'sso_token_ttl' => 'integer',
        'max_upload_mb' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $instance): void {
            if (empty($instance->sso_secret_encrypted)) {
                $instance->setSsoSecret(bin2hex(random_bytes(32)));
            }
        });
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

    public function rotateSecret(): void
    {
        $this->setSsoSecret(bin2hex(random_bytes(32)));
        $this->save();
    }
}
