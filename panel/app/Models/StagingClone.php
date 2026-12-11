<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StagingClone extends Model
{
    protected $table = 'rivo_staging_clones';

    protected $fillable = [
        'server_id',
        'source_domain_id',
        'source_domain',
        'staging_domain',
        'staging_docroot',
        'staging_db',
        'noindex_enabled',
        'basic_auth_enabled',
        'status',
        'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];
}
