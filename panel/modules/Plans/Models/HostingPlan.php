<?php

namespace RivoCP\Plans\Models;

use Illuminate\Database\Eloquent\Model;

class HostingPlan extends Model
{
    protected $table = 'rivo_hosting_plans';

    protected $fillable = [
        'name',
        'slug',
        'disk_quota_mb',
        'traffic_quota_mb',
        'max_web_domains',
        'max_databases',
        'max_mailboxes',
        'allow_web_terminal',
        'allow_workers',
        'allow_python',
        'allow_nodejs',
        'allow_cron',
        'quota_warn_pct',
    ];
}
