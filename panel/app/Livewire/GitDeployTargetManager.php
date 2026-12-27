<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\GitHub\Services\GitHubApiClient;
use RivoCP\GitHub\Services\GitHubWebhookProcessor;

/**
 * Context-aware GitHub Auto-Deploy component embedded directly inside
 * Website edit tabs and Docker Stack edit tabs.
 */
class GitDeployTargetManager extends Component
{
    public string $targetType = 'website';

    public int $targetId = 0;

    public string $targetLabel = '';

    public int $serverId = 1;

    public ?int $deploymentId = null;

    public string $connectionId = '';

    public string $repoFullName = '';

    public string $branch = 'main';

    public string $deployPath = '';

    public string $buildCommand = '';

    public ?int $githubHookId = null;

    public string $webhookUrl = '';

    public string $deployKeyPublic = '';

    public string $lastStatus = 'idle';

    public string $lastCommitSha = '';

    /** @var array<int, array{id: int, label: string, github_login: string}> */
    public array $connections = [];

    /** @var array<int, array{full_name: string, default_branch: string, private: bool}> */
    public array $availableRepos = [];

    /** @var array<int, array<string, mixed>> */
    public array $deliveries = [];

    public function mount(string $targetType, int $targetId, string $targetLabel = '', int $serverId = 1): void
    {
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        $this->targetLabel = $targetLabel;
        $this->serverId = $serverId ?: 1;
        $this->loadState();
    }

    public function loadState(): void
    {
        $this->connections = [];
        $this->availableRepos = [];
        $this->deliveries = [];

        $ownerId = (int) (auth()->id() ?? 0);

        if ($ownerId > 0 && Schema::hasTable('rivo_github_connections')) {
            foreach (DB::table('rivo_github_connections')->where('sys_userid', $ownerId)->orderByDesc('id')->get() as $c) {
                $this->connections[] = [
                    'id' => (int) $c->id,
                    'label' => (string) $c->label,
                    'github_login' => (string) $c->github_login,
                ];
                $repos = json_decode((string) ($c->repos_cache_json ?: '[]'), true) ?: [];
                foreach ($repos as $r) {
                    if (! empty($r['full_name'])) {
                        $this->availableRepos[$r['full_name']] = [
                            'full_name' => (string) $r['full_name'],
                            'default_branch' => (string) ($r['default_branch'] ?? 'main'),
                            'private' => (bool) ($r['private'] ?? false),
                        ];
                    }
                }
            }
            $this->availableRepos = array_values($this->availableRepos);
            if ($this->connectionId === '' && ! empty($this->connections)) {
                $this->connectionId = (string) $this->connections[0]['id'];
            }
        }

        if (! Schema::hasTable('rivo_github_deployments')) {
            return;
        }

        $dep = DB::table('rivo_github_deployments')
            ->where('target_type', $this->targetType)
            ->where('target_id', $this->targetId)
            ->first();

        if ($dep) {
            $this->deploymentId = (int) $dep->id;
            $this->connectionId = $dep->connection_id ? (string) $dep->connection_id : $this->connectionId;
            $this->repoFullName = (string) $dep->repo_full_name;
            $this->branch = (string) ($dep->branch ?: 'main');
            $this->deployPath = (string) ($dep->deploy_path ?? '');
            $this->buildCommand = (string) ($dep->build_command ?? '');
            $this->githubHookId = $dep->github_hook_id ? (int) $dep->github_hook_id : null;
            $this->webhookUrl = url('/api/v1/github/webhooks/' . $this->deploymentId);
            $this->deployKeyPublic = (string) ($dep->deploy_key_public ?? '');
            $this->lastStatus = (string) ($dep->last_status ?: 'idle');
            $this->lastCommitSha = substr((string) ($dep->last_commit_sha ?? ''), 0, 7);

            if (Schema::hasTable('rivo_github_webhook_deliveries')) {
                foreach (DB::table('rivo_github_webhook_deliveries')->where('deployment_id', $this->deploymentId)->orderByDesc('id')->limit(15)->get() as $d) {
                    $this->deliveries[] = [
                        'event_name' => (string) $d->event_name,
                        'branch' => (string) $d->branch,
                        'commit_sha' => substr((string) $d->commit_sha, 0, 7),
                        'status' => (string) $d->status,
                        'message' => (string) $d->message,
                        'created_at' => (string) $d->created_at,
                    ];
                }
            }
        }
    }

    public function saveBinding(): void
    {
        if (empty($this->connections)) {
            Notification::make()
                ->title('Kein GitHub-Konto verknüpft')
                ->body('Bitte verknüpfe zuerst dein eigenes GitHub-Konto unter Mein Profil → Git & Repositories.')
                ->warning()
                ->send();

            return;
        }

        $this->validate([
            'connectionId' => ['required', 'integer', 'exists:rivo_github_connections,id'],
            'repoFullName' => ['required', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/'],
            'branch' => ['required', 'string', 'max:128'],
        ]);

        $ownerId = (int) (auth()->id() ?? 0);
        $ownsConn = DB::table('rivo_github_connections')
            ->where('id', (int) $this->connectionId)
            ->where('sys_userid', $ownerId)
            ->exists();
        if (! $ownsConn) {
            Notification::make()->title('Ungültiges GitHub-Konto')->danger()->send();

            return;
        }

        if (! Schema::hasTable('rivo_github_deployments')) {
            return;
        }

        if ($this->deploymentId) {
            DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->update([
                'connection_id' => (int) $this->connectionId,
                'repo_full_name' => trim($this->repoFullName),
                'branch' => trim($this->branch) ?: 'main',
                'deploy_path' => trim($this->deployPath),
                'build_command' => trim($this->buildCommand),
                'updated_at' => now(),
            ]);
        } else {
            $this->deploymentId = (int) DB::table('rivo_github_deployments')->insertGetId([
                'connection_id' => (int) $this->connectionId,
                'server_id' => $this->serverId,
                'target_type' => $this->targetType,
                'target_id' => $this->targetId,
                'target_label' => $this->targetLabel,
                'repo_full_name' => trim($this->repoFullName),
                'branch' => trim($this->branch) ?: 'main',
                'deploy_path' => trim($this->deployPath),
                'build_command' => trim($this->buildCommand),
                'webhook_secret_encrypted' => Crypt::encryptString(bin2hex(random_bytes(24))),
                'last_status' => 'idle',
                'active' => 'y',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->loadState();
        Notification::make()->title('Git-Repository verknüpft')->success()->send();
    }

    public function registerWebhook(): void
    {
        if (! $this->deploymentId) {
            $this->saveBinding();
        }
        $dep = DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->first();
        if (! $dep || ! $dep->connection_id) {
            Notification::make()->title('Kein GitHub-Konto unter Mein Profil → Git & Repositories verbunden')->warning()->send();

            return;
        }

        $conn = DB::table('rivo_github_connections')
            ->where('id', (int) $dep->connection_id)
            ->where('sys_userid', (int) (auth()->id() ?? 0))
            ->first();
        if (! $conn) {
            return;
        }

        $res = app(GitHubApiClient::class)->registerWebhook(
            Crypt::decryptString((string) $conn->token_encrypted),
            (string) $dep->repo_full_name,
            url('/api/v1/github/webhooks/' . $this->deploymentId),
            Crypt::decryptString((string) $dep->webhook_secret_encrypted)
        );

        if (! $res['ok']) {
            Notification::make()->title('GitHub-Webhook fehlgeschlagen')->body($res['error'])->danger()->send();

            return;
        }

        DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->update([
            'github_hook_id' => $res['hook_id'],
            'updated_at' => now(),
        ]);

        $this->loadState();
        Notification::make()->title("Webhook automatisch in GitHub eingetragen (#{$res['hook_id']})")->success()->send();
    }

    public function provisionDeployKey(): void
    {
        if (! $this->deploymentId) {
            $this->saveBinding();
        }
        $dep = DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->first();
        if (! $dep) {
            return;
        }

        $client = app(GitHubApiClient::class);
        $kp = $client->generateSshDeployKeyPair('rivocp-' . $this->targetLabel);

        DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->update([
            'deploy_key_public' => $kp['public'],
            'deploy_key_private_encrypted' => Crypt::encryptString($kp['private']),
            'updated_at' => now(),
        ]);

        $msg = 'RSA-4096 SSH Deploy Key generiert.';
        if ($dep->connection_id) {
            $conn = DB::table('rivo_github_connections')
                ->where('id', (int) $dep->connection_id)
                ->where('sys_userid', (int) (auth()->id() ?? 0))
                ->first();
            if ($conn) {
                $res = $client->registerDeployKey(
                    Crypt::decryptString((string) $conn->token_encrypted),
                    (string) $dep->repo_full_name,
                    'RivoCP Deploy (' . $this->targetLabel . ')',
                    $kp['public']
                );
                $msg = $res['ok']
                    ? "SSH Deploy Key generiert & automatisch bei GitHub hinterlegt (#{$res['key_id']})."
                    : "SSH Deploy Key generiert (Auto-Upload: {$res['error']}).";
            }
        }

        $this->loadState();
        Notification::make()->title('SSH Deploy Key bereit')->body($msg)->success()->send();
    }

    public function deployNow(): void
    {
        if (! $this->deploymentId) {
            $this->saveBinding();
        }
        $dep = DB::table('rivo_github_deployments')->where('id', $this->deploymentId)->first();
        if (! $dep) {
            return;
        }

        app(GitHubWebhookProcessor::class)->queueDeployment($dep, '', 'Manual deploy', 'manual');
        $this->loadState();
        Notification::make()->title("Git-Deployment für {$dep->repo_full_name} eingereiht")->success()->send();
    }

    public function render()
    {
        return view('livewire.git-deploy-target-manager', [
            'profileUrl' => \App\Filament\Pages\UserProfile::getUrl(),
        ]);
    }
}
