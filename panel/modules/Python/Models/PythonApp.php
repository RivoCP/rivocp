<?php

namespace RivoCP\Python\Models;

use Illuminate\Database\Eloquent\Model;

class PythonApp extends Model
{
    protected $table = 'rivo_python_apps';

    protected $fillable = [
        'server_id',
        'web_domain_id',
        'name',
        'slug',
        'domain',
        'app_root',
        'system_user',
        'python_version',
        'server_type',
        'entrypoint',
        'workers',
        'internal_port',
        'proxy_mode',
        'ssl_enabled',
        'env_vars_encrypted',
        'desired_state',
        'status',
    ];
}
