<?php

namespace App\Livewire;

use App\Models\WebDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Interactive xterm.js Web-SSH Terminal powered by rivocpd's native Go PTY WebSocket server.
 * Issues short-lived (45s), single-use HMAC-SHA256 session tokens:
 * - Admin scope (`server`): Root shell in `/root`
 * - User scope (`website`): Strictly isolated shell as the domain's Linux user inside `document_root/web`
 */
class WebTerminalPanel extends Component
{
    public string $scope = 'server';

    public int $serverId = 1;

    public int $webDomainId = 0;

    public string $targetUser = 'root';

    public string $cwd = '/root';

    public string $terminalId = '';

    public function mount(string $scope = 'server', int $serverId = 1, int $webDomainId = 0): void
    {
        $this->scope = $scope;
        $this->serverId = $serverId;
        $this->webDomainId = $webDomainId;
        $this->terminalId = 'rivo-xterm-' . $scope . '-' . ($webDomainId ?: $serverId);

        if ($this->scope === 'website' && $this->webDomainId > 0) {
            $domain = $this->resolveAuthorizedDomain();
            abort_unless($domain !== null, 403);
            $this->cwd = rtrim((string) $domain->document_root, '/') . '/web';
            $this->targetUser = preg_match('/^[a-z][a-z0-9_-]{1,31}$/', (string) $domain->system_user)
                ? (string) $domain->system_user
                : 'www-data';
        } else {
            abort_unless((bool) auth()->user()?->isAdmin(), 403);
            $this->cwd = '/root';
            $this->targetUser = 'root';
        }
    }

    /**
     * Issue a 45-second single-use HMAC-SHA256 token for rivocpd's PTY WebSocket endpoint.
     *
     * @return array{ok: bool, ws_url?: string, error?: string}
     */
    public function requestSessionToken(): array
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if ($this->scope === 'server') {
            abort_unless($user->typ === 'admin', 403);
            $termUser = 'root';
            $termCwd = '/root';
        } else {
            $domain = $this->resolveAuthorizedDomain();
            abort_unless($domain !== null, 403);
            $termCwd = rtrim((string) $domain->document_root, '/') . '/web';
            $termUser = preg_match('/^[a-z][a-z0-9_-]{1,31}$/', (string) $domain->system_user)
                ? (string) $domain->system_user
                : 'www-data';
            if ($termUser === 'root') {
                return ['ok' => false, 'error' => 'Website-Terminal darf nicht als root gestartet werden.'];
            }
        }

        $secretPath = '/etc/rivocpd/terminal.secret';
        if (! is_readable($secretPath)) {
            return ['ok' => false, 'error' => 'Terminal-Secret (/etc/rivocpd/terminal.secret) nicht lesbar. Bitte rivocpd neu starten.'];
        }
        $secret = trim((string) @file_get_contents($secretPath));
        if (strlen($secret) < 32) {
            return ['ok' => false, 'error' => 'Ungültiges Terminal-Secret.'];
        }

        $claims = [
            'jti' => (string) Str::uuid(),
            'exp' => time() + 45,
            'scope' => $this->scope,
            'user' => $termUser,
            'cwd' => $termCwd,
        ];
        $payloadB64 = rtrim(strtr(base64_encode((string) json_encode($claims, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payloadB64, $secret);
        $token = $payloadB64 . '.' . $sig;

        $this->auditLog($termUser, $termCwd);

        $scheme = request()->isSecure() ? 'wss' : 'ws';
        $host = request()->getHttpHost();

        return [
            'ok' => true,
            'ws_url' => "{$scheme}://{$host}/_terminal/ws?token=" . rawurlencode($token),
        ];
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

    private function auditLog(string $termUser, string $dir): void
    {
        try {
            if (Schema::hasTable('rivo_audit_log')) {
                DB::table('rivo_audit_log')->insert([
                    'user_id' => (int) (auth()->user()?->userid ?? 0),
                    'username' => (string) (auth()->user()?->username ?? 'unknown'),
                    'action' => 'xterm_pty_' . $this->scope,
                    'entity_type' => $this->scope === 'website' ? 'web_domain' : 'server',
                    'entity_id' => $this->scope === 'website' ? $this->webDomainId : $this->serverId,
                    'details' => json_encode(['linux_user' => $termUser, 'cwd' => $dir]),
                    'ip_address' => (string) request()->ip(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Non-blocking audit log
        }
    }

    public function render()
    {
        $quickCommands = $this->scope === 'website'
            ? ['ls -la', 'php -v', 'composer --version', 'git status', 'du -sh .']
            : ['htop', 'df -h', 'free -h', 'systemctl status rivocpd --no-pager', 'tail -n 30 /var/log/nginx/error.log'];

        return view('livewire.web-terminal-panel', [
            'quickCommands' => $quickCommands,
        ]);
    }
}
