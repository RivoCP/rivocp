<?php

namespace RivoCP\Migrator\Models;

use Illuminate\Database\Eloquent\Model;

class MigrationJob extends Model
{
    protected $table = 'rivo_migration_jobs';

    protected $fillable = [
        'server_id',
        'source_format',
        'source_path',
        'dry_run',
        'import_web',
        'import_db',
        'import_mail',
        'import_dns',
        'plan_json',
        'status',
        'summary',
        'created_by',
    ];
}
