<?php

namespace RivoCP\Workers\Models;

use Illuminate\Database\Eloquent\Model;

class BackgroundWorker extends Model
{
    protected $table = 'rivo_background_workers';

    protected $fillable = [
        'server_id',
        'web_domain_id',
        'name',
        'slug',
        'system_user',
        'working_dir',
        'command',
        'numprocs',
        'auto_restart',
        'status',
    ];
}
