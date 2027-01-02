<?php

namespace App\Services;

class SystemInspectorService
{
    /** @var list<int> Internal service ports that should NOT be exposed on 0.0.0.0 / :: */
    private const INTERNAL_PORTS = [3306, 5432, 6379, 8085, 11334, 27017, 11211];

    /**
     * Top processes sorted by CPU usage.
     *
     * @return array<int, array{pid: int, user: string, cpu: string, mem: string, stat: string, comm: string, args: string}>
     */
    public static function topProcesses(int $limit = 35): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }
        $limit = max(5, min(100, $limit));
        $raw = trim((string) \rivo_shell_exec('ps -eo pid=,user=,pcpu=,pmem=,stat=,comm=,args= --sort=-pcpu 2>/dev/null | head -n ' . $limit));
        if ($raw === '') {
            return [];
        }

        $rows = [];
        foreach (explode("\n", $raw) as $line) {
            $parts = preg_split('/\s+/', trim($line), 7);
            if (! is_array($parts) || count($parts) < 6) {
                continue;
            }
            $rows[] = [
                'pid' => (int) $parts[0],
                'user' => $parts[1],
                'cpu' => $parts[2],
                'mem' => $parts[3],
                'stat' => $parts[4],
                'comm' => $parts[5],
                'args' => mb_substr($parts[6] ?? $parts[5], 0, 140),
            ];
        }

        return $rows;
    }

    /**
     * Listening TCP/UDP sockets via `ss -tulnpH` with public-exposure security warnings.
     *
     * @return array<int, array{proto: string, bind: string, port: int, process: string, scope: string, warning: bool}>
     */
    public static function listeningPorts(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return [];
        }
        $raw = trim((string) \rivo_shell_exec('ss -tulnpH 2>/dev/null'));
        if ($raw === '') {
            return [];
        }

        $rows = [];
        $seen = [];
        foreach (explode("\n", $raw) as $line) {
            $cols = preg_split('/\s+/', trim($line), 7);
            if (! is_array($cols) || count($cols) < 5) {
                continue;
            }
            $proto = strtoupper($cols[0]);
            $local = $cols[4];
            $procRaw = $cols[6] ?? '';
            $proc = '—';
            if (preg_match('/"([^"]+)"/', $procRaw, $m)) {
                $proc = $m[1];
            }

            $port = 0;
            $bind = $local;
            if (preg_match('/^(.+):(\d+)$/', $local, $pm)) {
                $bind = trim($pm[1], '[]');
                $port = (int) $pm[2];
            }
            $key = "{$proto}:{$bind}:{$port}";
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $isLoopback = in_array($bind, ['127.0.0.1', '::1', '127.0.0.53', '127.0.0.54'], true) || str_starts_with($bind, '127.');
            $isPublic = ! $isLoopback;
            $warning = $isPublic && in_array($port, self::INTERNAL_PORTS, true);

            $rows[] = [
                'proto' => $proto,
                'bind' => $bind,
                'port' => $port,
                'process' => $proc,
                'scope' => $isLoopback ? 'loopback' : 'public',
                'warning' => $warning,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $a['port'] <=> $b['port']);

        return $rows;
    }

    /**
     * Parse UFW firewall status & numbered rules.
     *
     * @return array{active: bool, rules: array<int, array{num: int, to: string, action: string, from: string}>}
     */
    public static function firewallStatus(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return ['active' => false, 'rules' => []];
        }

        $raw = '';
        foreach ([
            'sudo -n /usr/sbin/ufw status numbered 2>/dev/null',
            'sudo -n ufw status numbered 2>/dev/null',
            'ufw status numbered 2>/dev/null',
        ] as $cmd) {
            $out = (string) \rivo_shell_exec($cmd);
            if ($out !== '' && str_contains(strtolower($out), 'status:')) {
                $raw = $out;
                break;
            }
        }

        $active = str_contains(strtolower($raw), 'status: active');
        $rules = [];
        foreach (explode("\n", $raw) as $line) {
            if (preg_match('/^\[\s*(\d+)\]\s+(.+?)\s+(ALLOW IN|DENY IN|REJECT IN|LIMIT IN|ALLOW|DENY|REJECT|LIMIT)\s+(.+)$/i', trim($line), $m)) {
                $rules[] = [
                    'num' => (int) $m[1],
                    'to' => trim($m[2]),
                    'action' => strtoupper(trim($m[3])),
                    'from' => trim($m[4]),
                ];
            }
        }

        // Non-root fallback when `ufw status` cannot run without sudoers permission
        if (! $active && $raw === '') {
            $svc = trim((string) \rivo_shell_exec('systemctl is-active ufw 2>/dev/null'));
            if ($svc === 'active') {
                $active = true;
            } elseif (is_readable('/etc/ufw/ufw.conf')) {
                $conf = (string) @file_get_contents('/etc/ufw/ufw.conf');
                if (preg_match('/^\s*ENABLED\s*=\s*yes\b/im', $conf)) {
                    $active = true;
                }
            }
        }

        return ['active' => $active, 'rules' => $rules];
    }

    /**
     * Inspect SSH daemon security configuration & recent failed login attempts.
     *
     * @return array{port: string, permit_root_login: string, password_auth: string, pubkey_auth: string, failed_24h: int}
     */
    public static function sshSecurityStatus(): array
    {
        $status = [
            'port' => '22',
            'permit_root_login' => 'prohibit-password',
            'password_auth' => 'yes',
            'pubkey_auth' => 'yes',
            'failed_24h' => 0,
        ];
        if (PHP_OS_FAMILY === 'Windows') {
            return $status;
        }

        $files = array_merge(['/etc/ssh/sshd_config'], glob('/etc/ssh/sshd_config.d/*.conf') ?: []);
        foreach ($files as $f) {
            if (! is_readable($f)) {
                continue;
            }
            foreach (@file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $t = trim($line);
                if ($t === '' || str_starts_with($t, '#')) {
                    continue;
                }
                if (preg_match('/^Port\s+(\d+)/i', $t, $m)) {
                    $status['port'] = $m[1];
                } elseif (preg_match('/^PermitRootLogin\s+(\S+)/i', $t, $m)) {
                    $status['permit_root_login'] = strtolower($m[1]);
                } elseif (preg_match('/^PasswordAuthentication\s+(\S+)/i', $t, $m)) {
                    $status['password_auth'] = strtolower($m[1]);
                } elseif (preg_match('/^PubkeyAuthentication\s+(\S+)/i', $t, $m)) {
                    $status['pubkey_auth'] = strtolower($m[1]);
                }
            }
        }

        $failed = trim((string) \rivo_shell_exec('journalctl -u ssh -u sshd --since "24 hours ago" --no-pager 2>/dev/null | grep -ci "Failed password"'));
        if (is_numeric($failed)) {
            $status['failed_24h'] = (int) $failed;
        }

        return $status;
    }
}
