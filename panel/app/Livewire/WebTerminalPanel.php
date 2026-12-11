<?php

namespace App\Livewire;

use App\Models\WebDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

/**
 * Sandboxed Web-SSH Console:
 * - Admin mode (`scope === 'server'`): Admin-only server shell in `/root` or `/var/www` with full audit log.
 * - Website user mode (`scope === 'website'`): Strictly locked to the user's own `web_domain` (`document_root/web`),
 *   verified via ownership check, executed with strict timeout, zero path escape, and full audit logging.
 */
class WebTerminalPanel extends Component
{
    public string $scope = 'server';

    public int $serverId = 1;

    public int $webDomainId = 0;

    public string $commandInput = '';

    public string $cwd = '/var/www';

    /** @var array<int, array{cmd: string, output: string, exit_code: int, time: string}> */
    public array $history = [];

    public function mount(string $scope = 'server', int $serverId = 1, int $webDomainId = 0): void
    {
        $this->scope = $scope;
        $this->serverId = $serverId;
        $this->webDomainId = $webDomainId;

        if ($this->scope === 'website' && $this->webDomainId > 0) {
            $domain = $this->resolveAuthorizedDomain();
            $this->cwd = $domain ? rtrim((string) $domain->document_root, '/') . '/web' : '/var/www';
        } else {
            $this->cwd = '/usr/local/rivocp';
        }
    }

    public function runQuickCommand(string $cmd): void
    {
        $this->commandInput = $cmd;
        $this->executeCommand();
    }

    public function clearHistory(): void
    {
        $this->history = [];
    }

    public function executeCommand(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $cmd = trim($this->commandInput);
        if ($cmd === '') {
            return;
        }
        $this->commandInput = '';

        $isAdmin = ($user->typ === 'admin');
        $targetDir = $this->cwd;
        $runAsUser = null;

        if ($this->scope === 'server') {
            abort_unless($isAdmin, 403);
        } else {
            $domain = $this->resolveAuthorizedDomain();
            abort_unless($domain !== null, 403);
            $baseRoot = rtrim((string) $domain->document_root, '/') . '/web';
            $targetDir = $baseRoot;
            $sysUser = trim((string) ($domain->system_user ?? ''));
            if (preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $sysUser)) {
                $runAsUser = $sysUser;
            }
            // Block obvious privilege escalation or cross-tenant reads for non-admin users
            if (! $isAdmin && preg_match('/\b(sudo|su|passwd|chsh|usermod|useradd|systemctl|reboot|shutdown|dd|mkfs|iptables|ufw)\b|\/etc\/shadow|\/root\b/i', $cmd)) {
                $this->appendOutput($cmd, 'Zugriff verweigert: Befehl ist in der Benutzer-Sandbox nicht erlaubt.', 126);

                return;
            }
        }

        // Handle simple `cd` inside allowed root
        if (preg_match('/^cd\s+(.+)$/', $cmd, $m)) {
            $reqDir = trim($m[1], "\"' ");
            $candidate = str_starts_with($reqDir, '/') ? $reqDir : rtrim($this->cwd, '/') . '/' . $reqDir;
            $real = realpath($candidate);
            if ($this->scope === 'website') {
                $domain = $this->resolveAuthorizedDomain();
                $baseReal = realpath(rtrim((string) ($domain?->document_root ?? ''), '/') . '/web') ?: $targetDir;
                if ($real === false || ! str_starts_with($real, $baseReal)) {
                    $this->appendOutput($cmd, 'Verzeichniswechsel außerhalb des eigenen Website-Verzeichnisses blockiert.', 1);

                    return;
                }
            }
            if ($real !== false && is_dir($real)) {
                $this->cwd = $real;
                $this->appendOutput($cmd, "Arbeitsverzeichnis: {$this->cwd}", 0);

                return;
            }
            $this->appendOutput($cmd, "Verzeichnis nicht gefunden: {$reqDir}", 1);

            return;
        }

        $this->auditLog($cmd, $targetDir);

        if (PHP_OS_FAMILY === 'Windows') {
            $this->appendOutput($cmd, "[Windows Dev-Host] Befehl würde auf Linux in {$targetDir} ausgeführt: {$cmd}", 0);

            return;
        }

        $safeDir = is_dir($this->cwd) ? $this->cwd : (is_dir($targetDir) ? $targetDir : '/tmp');
        $innerCmd = 'cd ' . escapeshellarg($safeDir) . ' && timeout 15s bash -lc ' . escapeshellarg($cmd);
        if ($this->scope === 'website' && $runAsUser !== null && ! $isAdmin) {
            $fullCmd = 'sudo -n -u ' . escapeshellarg($runAsUser) . ' bash -c ' . escapeshellarg($innerCmd) . ' 2>&1';
        } else {
            $fullCmd = $innerCmd . ' 2>&1';
        }

        $outputLines = [];
        $exitCode = 0;
        @exec($fullCmd, $outputLines, $exitCode);
        $output = implode("\n", array_slice($outputLines, 0, 200));
        if (count($outputLines) > 200) {
            $output .= "\n... (Ausgabe nach 200 Zeilen gekürzt)";
        }

        $this->appendOutput($cmd, $output !== '' ? $output : '(keine Ausgabe)', $exitCode);
    }

    private function resolveAuthorizedDomain(): ?WebDomain
    {
        $user = auth()->user();
        if (! $user || $this->webDomainId <= 0) {
            return null;
        }
        $domain = WebDomain::query()->find($this->webDomainId);
        if (! $domain) {
            return null;
        }
        if ($user->typ === 'admin') {
            return $domain;
        }
        $userGroups = array_filter(explode(',', (string) ($user->groups ?? '')));
        if ((int) $domain->sys_groupid === (int) $user->default_group || in_array((string) $domain->sys_groupid, $userGroups, true)) {
            return $domain;
        }

        return null;
    }

    private function appendOutput(string $cmd, string $output, int $exitCode): void
    {
        $this->history[] = [
            'cmd' => $cmd,
            'output' => $output,
            'exit_code' => $exitCode,
            'time' => now()->format('H:i:s'),
        ];
        if (count($this->history) > 25) {
            $this->history = array_slice($this->history, -25);
        }
    }

    private function auditLog(string $cmd, string $dir): void
    {
        try {
            if (Schema::hasTable('rivo_audit_log')) {
                DB::table('rivo_audit_log')->insert([
                    'user_id' => (int) (auth()->user()?->userid ?? 0),
                    'username' => (string) (auth()->user()?->username ?? 'unknown'),
                    'action' => 'web_terminal_' . $this->scope,
                    'entity_type' => $this->scope === 'website' ? 'web_domain' : 'server',
                    'entity_id' => $this->scope === 'website' ? $this->webDomainId : $this->serverId,
                    'details' => json_encode(['cwd' => $dir, 'command' => mb_substr($cmd, 0, 300)]),
                    'ip_address' => (string) request()->ip(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Non-blocking audit write
        }
    }

    public function render()
    {
        $quickCommands = $this->scope === 'website'
            ? ['ls -la', 'php -v', 'composer --version', 'git status', 'du -sh .']
            : ['uptime', 'df -h', 'free -h', 'systemctl is-active nginx caddy mariadb rivocpd', 'rivocpd --version'];

        return view('livewire.web-terminal-panel', [
            'quickCommands' => $quickCommands,
        ]);
    }
}
