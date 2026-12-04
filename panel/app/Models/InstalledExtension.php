<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstalledExtension extends Model
{
    protected $table = 'rivo_installed_extensions';

    public const CREATED_AT = 'installed_at';

    protected $fillable = [
        'extension_id',
        'server_id',
        'status',
        'version',
        'config_json',
        'installed_by',
        'installed_at',
        'updated_at',
    ];

    protected $casts = [
        'server_id' => 'integer',
        'installed_by' => 'integer',
        'installed_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
