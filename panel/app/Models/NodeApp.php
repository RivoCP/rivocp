<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class NodeApp extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'rivo_node_apps';

    public $timestamps = false;

    protected $fillable = [
        'sys_userid',
        'sys_groupid',
        'sys_perm_user',
        'sys_perm_group',
        'sys_perm_other',
        'server_id',
        'app_name',
        'domain',
        'node_version',
        'app_root',
        'git_repo',
        'git_branch',
        'build_command',
        'start_command',
        'listen_port',
        'env_vars_encrypted',
        'ssl_enabled',
        'active',
        'status',
    ];

    protected $hidden = [
        'env_vars_encrypted',
    ];

    public function setPlainEnvVars(string $plain): void
    {
        $this->env_vars_encrypted = trim($plain) !== '' ? Crypt::encryptString($plain) : null;
    }

    public function getDecryptedEnvVars(): string
    {
        if (empty($this->env_vars_encrypted)) {
            return '';
        }

        try {
            return Crypt::decryptString((string) $this->env_vars_encrypted);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function nextAvailablePort(int $serverId = 1, int $startPort = 3001): int
    {
        $max = (int) static::withoutGlobalScopes()
            ->where('server_id', $serverId)
            ->max('listen_port');

        return max($startPort, $max + 1);
    }
}
