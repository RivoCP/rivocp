<?php

namespace RivoCP\FileManager\Models;

use Illuminate\Database\Eloquent\Model;

class FileManagerSsoToken extends Model
{
    protected $table = 'rivo_filemanager_sso_tokens';

    protected $primaryKey = 'token_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'instance_id',
        'domain_id',
        'domain',
        'chroot_path',
        'system_user',
        'rivo_user_id',
        'sys_groupid',
        'token_hash',
        'ip_address',
        'expires_at',
        'consumed_at',
        'created_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'instance_id' => 'integer',
        'domain_id' => 'integer',
        'rivo_user_id' => 'integer',
        'sys_groupid' => 'integer',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
