<?php

namespace RivoCP\AppInstaller\Models;

use Illuminate\Database\Eloquent\Model;

class AppInstallation extends Model
{
    protected $table = 'rivo_app_installations';

    protected $fillable = [
        'server_id',
        'web_domain_id',
        'domain',
        'app_slug',
        'app_name',
        'app_version',
        'install_path',
        'database_name',
        'admin_email',
        'admin_url',
        'status',
        'last_output',
    ];
}
