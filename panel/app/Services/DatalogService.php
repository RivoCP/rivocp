<?php

namespace App\Services;

use App\Support\DnsModeResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Writes configuration changes into RivoCP's `sys_datalog` table
 * so the existing `server/` daemon picks them up and applies them to
 * Apache/NGINX, Postfix, Dovecot, Rspamd, BIND9, Pure-FTPd, etc.
 */
class DatalogService
{
    /**
     * @param  array<string, mixed>  $oldRecord
     * @param  array<string, mixed>  $newRecord
     */
    public function record(
        string $table,
        string $action,
        string $primaryField,
        int|string $primaryId,
        array $oldRecord = [],
        array $newRecord = [],
        ?int $serverId = null,
    ): int {
        if (in_array($table, ['dns_soa', 'dns_rr'], true) && DnsModeResolver::isCloudflareActive()) {
            // External Cloudflare DNS mode is active — never queue local BIND9/PowerDNS jobs.
            return 0;
        }

        $actionCode = match (strtoupper($action)) {
            'INSERT', 'I' => 'i',
            'UPDATE', 'U' => 'u',
            'DELETE', 'D' => 'd',
            default => throw new \InvalidArgumentException("Unsupported datalog action: {$action}"),
        };

        $resolvedServerId = $serverId
            ?? (isset($newRecord['server_id']) ? (int) $newRecord['server_id'] : null)
            ?? (isset($oldRecord['server_id']) ? (int) $oldRecord['server_id'] : 0);

        $username = Auth::user()?->username ?? 'admin';

        return (int) DB::table('sys_datalog')->insertGetId([
            'server_id' => $resolvedServerId,
            'dbtable' => $table,
            'dbidx' => "{$primaryField}:{$primaryId}",
            'action' => $actionCode,
            'tstamp' => time(),
            'user' => $username,
            'data' => serialize([
                'new' => $newRecord,
                'old' => $oldRecord,
            ]),
            'status' => 'pending',
            'error' => '',
            'session_id' => session()->getId() ?: '',
        ]);
    }
}
