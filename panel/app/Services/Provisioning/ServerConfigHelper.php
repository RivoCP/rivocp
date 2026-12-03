<?php

namespace App\Services\Provisioning;

use Illuminate\Support\Facades\DB;

/**
 * Parses ISPConfig server.config INI sections ([web], [mail], [dns], etc.)
 * with safe modern Linux defaults.
 */
class ServerConfigHelper
{
    /**
     * @return array<string, string>
     */
    public function section(int $serverId, string $section): array
    {
        $raw = DB::table('server')->where('server_id', $serverId)->value('config');
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $current = null;
        $result = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }
            if (preg_match('/^\[([\w\d_]+)\]$/', $line, $m)) {
                $current = strtolower($m[1]);
                continue;
            }
            if ($current === strtolower($section) && str_contains($line, '=')) {
                [$k, $v] = explode('=', $line, 2);
                $result[trim($k)] = trim($v);
            }
        }

        return $result;
    }
}
