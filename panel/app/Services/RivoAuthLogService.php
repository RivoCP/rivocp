<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Writes structured JSON-lines security authentication events for CrowdSec (`RivoCP/rivocp` collection).
 *
 * Primary log path: `/var/log/rivocp/auth.log` (world-unreadable, readable by `crowdsec` via `adm` group).
 * Falls back to `storage/logs/auth.log` when `/var/log/rivocp` is unavailable (e.g. local dev / PHPUnit).
 */
class RivoAuthLogService
{
    public const DEFAULT_PATH = '/var/log/rivocp/auth.log';

    public function logFailedLogin(string $username, ?Request $request = null, string $reason = 'invalid_credentials'): void
    {
        $this->write('failed_login', $username, $request, $reason);
    }

    public function logFailedTwoFactor(string $username, ?Request $request = null, string $reason = 'invalid_2fa_code'): void
    {
        $this->write('failed_2fa', $username, $request, $reason);
    }

    public function logFailedApiAuth(?string $username = null, ?Request $request = null, string $reason = 'invalid_api_token'): void
    {
        $this->write('failed_api_auth', $username ?? 'api', $request, $reason);
    }

    public function resolveLogPath(): string
    {
        $configured = (string) config('logging.rivocp_auth_log', self::DEFAULT_PATH);
        $dir = dirname($configured);

        if ($configured !== '' && is_dir($dir) && is_writable($dir)) {
            return $configured;
        }

        if ($configured !== '' && is_file($configured) && is_writable($configured)) {
            return $configured;
        }

        return storage_path('logs/auth.log');
    }

    private function write(string $event, string $username, ?Request $request, string $reason): void
    {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $ip = $req ? trim((string) ($req->ip() ?? '')) : '';
        if ($ip === '') {
            $ip = '127.0.0.1';
        }

        $safeUser = preg_replace('/[\x00-\x1F\x7F]+/', '', trim($username)) ?? '';
        $safeUser = mb_substr($safeUser !== '' ? $safeUser : 'unknown', 0, 128);

        $path = $req ? ('/' . ltrim((string) $req->path(), '/')) : '/';
        $path = mb_substr(preg_replace('/[\x00-\x1F\x7F]+/', '', $path) ?? '/', 0, 200);

        $payload = json_encode([
            'ts' => gmdate('Y-m-d\TH:i:s\Z'),
            'service' => 'rivocp',
            'event' => $event,
            'source_ip' => $ip,
            'target_user' => $safeUser,
            'path' => $path,
            'reason' => $reason,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (! is_string($payload)) {
            return;
        }

        $logFile = $this->resolveLogPath();
        $dir = dirname($logFile);
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        @file_put_contents($logFile, $payload . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
