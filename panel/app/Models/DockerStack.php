<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class DockerStack extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_docker_stacks';

    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'stack_name',
        'domain',
        'proxy_mode',
        'internal_port',
        'git_repo',
        'git_branch',
        'compose_path',
        'webhook_secret_encrypted',
        'compose_yaml',
        'env_vars_encrypted',
        'cpu_limit',
        'memory_limit',
        'ssl_enabled',
        'desired_state',
        'status',
    ];

    protected $hidden = [
        'env_vars_encrypted',
        'webhook_secret_encrypted',
    ];

    public function ensureWebhookSecret(): string
    {
        $existing = $this->getDecryptedWebhookSecret();
        if ($existing !== '') {
            return $existing;
        }
        $secret = bin2hex(random_bytes(24));
        $this->webhook_secret_encrypted = Crypt::encryptString($secret);
        $this->save();

        return $secret;
    }

    public function getDecryptedWebhookSecret(): string
    {
        if (empty($this->webhook_secret_encrypted)) {
            return '';
        }
        try {
            return Crypt::decryptString((string) $this->webhook_secret_encrypted);
        } catch (\Throwable) {
            return '';
        }
    }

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
}
