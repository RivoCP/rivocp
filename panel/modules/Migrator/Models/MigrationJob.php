<?php

namespace RivoCP\Migrator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class MigrationJob extends Model
{
    protected $table = 'rivo_migration_jobs';

    protected $fillable = [
        'server_id',
        'source_format',
        'connection_mode',
        'source_path',
        'source_host',
        'source_port',
        'source_user',
        'source_auth_type',
        'source_secret_encrypted',
        'source_api_url',
        'dry_run',
        'import_web',
        'import_db',
        'import_mail',
        'import_dns',
        'import_ssl_dkim',
        'plan_json',
        'status',
        'detected_panel',
        'progress_percent',
        'summary',
        'log_output',
        'created_by',
    ];

    protected $hidden = [
        'source_secret_encrypted',
    ];

    protected $casts = [
        'dry_run' => 'boolean',
        'import_web' => 'boolean',
        'import_db' => 'boolean',
        'import_mail' => 'boolean',
        'import_dns' => 'boolean',
        'import_ssl_dkim' => 'boolean',
        'source_port' => 'integer',
        'progress_percent' => 'integer',
    ];

    public function setPlainSecret(?string $secret): void
    {
        $trimmed = trim((string) $secret);
        $this->source_secret_encrypted = $trimmed !== '' ? Crypt::encryptString($trimmed) : null;
    }

    public function getDecryptedSecret(): ?string
    {
        if (empty($this->source_secret_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->source_secret_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
