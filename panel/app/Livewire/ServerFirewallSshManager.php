<?php

namespace App\Livewire;

use App\Services\DatalogService;
use App\Services\SystemInspectorService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ServerFirewallSshManager extends Component
{
    public int $serverId = 1;

    public string $newPort = '';

    public string $newProto = 'tcp';

    public string $newAction = 'allow';

    public string $newSource = '';

    public string $sshPort = '22';

    public bool $disablePasswordAuth = true;

    public bool $rootKeyOnly = true;

    public string $newSshKey = '';

    public function mount(int $serverId = 1): void
    {
        $this->serverId = $serverId;
        $ssh = SystemInspectorService::sshSecurityStatus();
        $this->sshPort = $ssh['port'];
        $this->disablePasswordAuth = ($ssh['password_auth'] === 'no');
        $this->rootKeyOnly = in_array($ssh['permit_root_login'], ['prohibit-password', 'without-password', 'no'], true);
    }

    public function addFirewallRule(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $port = trim($this->newPort);
        if (! preg_match('/^\d{1,5}(:\d{1,5})?$/', $port)) {
            Notification::make()->title('Ungültiger Port (z. B. 443 oder 8000:8100)')->danger()->send();

            return;
        }
        $proto = in_array($this->newProto, ['tcp', 'udp', 'any'], true) ? $this->newProto : 'tcp';
        $action = in_array($this->newAction, ['allow', 'deny', 'limit'], true) ? $this->newAction : 'allow';
        $source = trim($this->newSource);
        if ($source !== '' && ! preg_match('/^[0-9a-fA-F.:\/]{3,45}$/', $source)) {
            Notification::make()->title('Ungültige Quell-IP / CIDR')->danger()->send();

            return;
        }

        $this->queueSystemOp('ufw_add_rule', [
            'port' => $port,
            'proto' => $proto,
            'rule_action' => $action,
            'source' => $source,
        ], "Firewall-Regel ({$action} {$port}/{$proto}) eingereiht");

        $this->newPort = '';
        $this->newSource = '';
    }

    public function deleteFirewallRule(int $ruleNum): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);
        if ($ruleNum < 1) {
            return;
        }

        $this->queueSystemOp('ufw_delete_rule', ['rule_num' => $ruleNum], "Firewall-Regel #{$ruleNum} wird entfernt");
    }

    public function applySshHardening(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $port = max(22, min(65535, (int) $this->sshPort));
        $this->queueSystemOp('ssh_harden', [
            'ssh_port' => $port,
            'password_auth' => $this->disablePasswordAuth ? 'no' : 'yes',
            'permit_root_login' => $this->rootKeyOnly ? 'prohibit-password' : 'yes',
        ], "SSH-Hardening (Port {$port}) eingereiht");
    }

    public function addSshPublicKey(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $key = trim($this->newSshKey);
        if (! preg_match('/^(ssh-ed25519|ssh-rsa|ecdsa-sha2-nistp256)\s+[A-Za-z0-9+\/=]+(\s+[^\r\n]{1,120})?$/', $key)) {
            Notification::make()->title('Ungültiger SSH Public Key (erwartet ssh-ed25519 / ssh-rsa / ecdsa)')->danger()->send();

            return;
        }

        $this->queueSystemOp('ssh_add_key', ['public_key' => $key], 'SSH Public Key wird hinzugefügt');
        $this->newSshKey = '';
    }

    private function queueSystemOp(string $op, array $data, string $title): void
    {
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_system_ops',
                action: 'u',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: array_merge(['server_id' => $this->serverId, 'operation' => $op], $data),
                serverId: $this->serverId,
            );
        }

        Notification::make()->title($title)->body('rivocpd wendet die Änderung sicher an.')->success()->send();
    }

    public function render()
    {
        return view('livewire.server-firewall-ssh-manager', [
            'fw' => SystemInspectorService::firewallStatus(),
            'ssh' => SystemInspectorService::sshSecurityStatus(),
        ]);
    }
}
