<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupSchedule extends Model
{
    protected $table = 'rivo_backup_schedules';

    protected $fillable = [
        'server_id',
        'name',
        'scope',
        'target_domain',
        'frequency',
        'run_hour',
        'retention_days',
        'include_files',
        'include_databases',
        'include_mail',
        'active',
        'last_run_at',
    ];

    protected $casts = [
        'last_run_at' => 'datetime',
    ];
}
