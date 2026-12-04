<?php

namespace RivoCP\PhpMyAdmin\Models;

use Illuminate\Database\Eloquent\Model;

class PhpMyAdminSsoToken extends Model
{
    protected $table = 'rivo_phpmyadmin_sso_tokens';

    protected $primaryKey = 'token_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'instance_id',
        'database_id',
        'database_name',
        'db_username',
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
        'database_id' => 'integer',
        'rivo_user_id' => 'integer',
        'sys_groupid' => 'integer',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
