<?php

namespace RivoCP\GitHub\Filament\Pages;

use App\Models\DockerStack;
use App\Models\WebDomain;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\GitHub\Services\GitHubApiClient;
use RivoCP\GitHub\Services\GitHubWebhookProcessor;

class GitHubIntegrationPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.github-integration';

    public string $activeTab = 'deployments';

    // Connection form
    public string $connLabel = '';

    public string $connToken = '';

    // New Auto-Deploy binding form
    public string $selectedConnectionId = '';

    public string $targetType = 'docker_stack';

    public string $targetId = '';

    public string $repoFullName = '';

    public string $branch = 'main';

    public string $deployPath = '';

    public string $buildCommand = '';

    /** @var array<int, array<string, mixed>> */
    public array $connections = [];

    /** @var array<int, array{full_name: string, default_branch: string, private: bool}> */
    public array $availableRepos = [];

    /** @var array<int, array<string, mixed>> */
    public array $deployments = [];

    /** @var array<int, array<string, mixed>> */
    public array $deliveries = [];

    /** @var array<string, string> */
    public array $dockerStacks = [];

    /** @var array<string, string> */
    public array $websites = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('docker');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('GitHub Integration', 'GitHub Integration');
    }

    public function getTitle(): string
    {
        return RivoLang::label('GitHub Integration & Auto-Deploy', 'GitHub Integration & Auto-Deploy');
    }

    public function mount(): void
    {
        $this->reloadAll();
    }

    public function reloadAll(): void
    {
        $this->connections = [];
        $this->availableRepos = [];
        $this->deployments = [];
        $this->deliveries = [];
        $this->dockerStacks = [];
        $this->websites = [];

        if (Schema::hasTable('rivo_docker_stacks')) {
            $this->dockerStacks = DockerStack::query()
                ->orderBy('stack_name')
                ->pluck('stack_name', 'id')
                ->mapWithKeys(fn ($name, $id) => [(string) $id => (string) $name])
                ->all();
        }

        if (Schema::hasTable('web_domain')) {
            $this->websites = WebDomain::withoutGlobalScopes()
                ->where('type', 'vhost')
                ->orderBy('domain')
                ->pluck('domain', 'domain_id')
                ->mapWithKeys(fn ($dom, $id) => [(string) $id => (string) $dom])
                ->all();
        }

        if (Schema::hasTable('rivo_github_connections')) {
            $rows = DB::table('rivo_github_connections')->orderByDesc('id')->get();
            foreach ($rows as $row) {
                $repos = json_decode((string) ($row->repos_cache_json ?: '[]'), true) ?: [];
                $this->connections[] = [
                    'id' => (int) $row->id,
                    'label' => (string) $row->label,
                    'github_login' => (string) $row->github_login,
                    'repo_count' => (int) $row->repo_count,
                    'last_synced_at' => (string) ($row->last_synced_at ?: '—'),
                ];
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
            if ($this->selectedConnectionId === '' && ! empty($this->connections)) {
                $this->selectedConnectionId = (string) $this->connections[0]['id'];
            }
        }

        if (Schema::hasTable('rivo_github_deployments')) {
            $rows = DB::table('rivo_github_deployments')->orderByDesc('id')->get();
            foreach ($rows as $row) {
                $this->deployments[] = [
                    'id' => (int) $row->id,
                    'connection_id' => $row->connection_id ? (int) $row->connection_id : null,
                    'target_type' => (string) $row->target_type,
                    'target_label' => (string) $row->target_label,
                    'repo_full_name' => (string) $row->repo_full_name,
                    'branch' => (string) $row->branch,
                    'github_hook_id' => $row->github_hook_id ? (int) $row->github_hook_id : null,
                    'has_deploy_key' => filled($row->deploy_key_public),
                    'deploy_key_public' => (string) ($row->deploy_key_public ?? ''),
                    'webhook_url' => url('/api/v1/github/webhooks/' . (int) $row->id),
                    'last_commit_sha' => substr((string) ($row->last_commit_sha ?? ''), 0, 7),
                    'last_status' => (string) ($row->last_status ?: 'idle'),
                    'last_deployed_at' => (string) ($row->last_deployed_at ?: '—'),
                ];
            }
        }

        if (Schema::hasTable('rivo_github_webhook_deliveries')) {
            $rows = DB::table('rivo_github_webhook_deliveries')->orderByDesc('id')->limit(40)->get();
            foreach ($rows as $row) {
                $this->deliveries[] = [
                    'id' => (int) $row->id,
                    'event_name' => (string) $row->event_name,
                    'repo_full_name' => (string) $row->repo_full_name,
                    'branch' => (string) $row->branch,
                    'commit_sha' => substr((string) $row->commit_sha, 0, 7),
                    'status' => (string) $row->status,
                    'message' => (string) $row->message,
                    'created_at' => (string) $row->created_at,
                ];
            }
        }
    }

    public function connectAccount(): void
    {
        $this->validate([
            'connLabel' => ['required', 'string', 'max:128'],
            'connToken' => ['required', 'string', 'min:10'],
        ]);

        if (! Schema::hasTable('rivo_github_connections')) {
            Notification::make()->title('Migration 0017 fehlt')->danger()->send();

            return;
        }

        $client = app(GitHubApiClient::class);
        $check = $client->verifyToken(trim($this->connToken));
        if (! $check['ok']) {
            Notification::make()
                ->title('GitHub-Verbindung fehlgeschlagen')
                ->body($check['error'])
                ->danger()
                ->send();

            return;
        }

        $repos = $client->listRepositories(trim($this->connToken));

        DB::table('rivo_github_connections')->insert([
            'sys_userid' => (int) (auth()->id() ?? 1),
            'label' => trim($this->connLabel),
            'github_login' => $check['login'],
            'token_encrypted' => Crypt::encryptString(trim($this->connToken)),
            'repos_cache_json' => json_encode($repos),
            'repo_count' => count($repos),
            'active' => 'y',
            'last_synced_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->connLabel = '';
        $this->connToken = '';
        $this->reloadAll();

        Notification::make()
            ->title("GitHub-Konto @{$check['login']} verbunden (" . count($repos) . ' Repos geladen)')
            ->success()
            ->send();
    }

    public function syncConnection(int $id): void
    {
        $row = DB::table('rivo_github_connections')->where('id', $id)->first();
        if (! $row) {
            return;
        }

        try {
            $token = Crypt::decryptString((string) $row->token_encrypted);
        } catch (\Throwable) {
            Notification::make()->title('Token konnte nicht entschlüsselt werden')->danger()->send();

            return;
        }

        $repos = app(GitHubApiClient::class)->listRepositories($token);
        DB::table('rivo_github_connections')->where('id', $id)->update([
            'repos_cache_json' => json_encode($repos),
            'repo_count' => count($repos),
            'last_synced_at' => now(),
            'updated_at' => now(),
        ]);

        $this->reloadAll();
        Notification::make()->title(count($repos) . ' Repositories synchronisiert')->success()->send();
    }

    public function deleteConnection(int $id): void
    {
        DB::table('rivo_github_connections')->where('id', $id)->delete();
        $this->reloadAll();
        Notification::make()->title('GitHub-Verbindung entfernt')->warning()->send();
    }

    public function createDeployment(): void
    {
        $this->validate([
            'targetType' => ['required', 'in:docker_stack,website'],
            'repoFullName' => ['required', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/'],
            'branch' => ['required', 'string', 'max:128'],
        ]);

        if (! Schema::hasTable('rivo_github_deployments')) {
            return;
        }

        $targetId = (int) $this->targetId;
        $targetLabel = $this->targetType === 'docker_stack'
            ? ($this->dockerStacks[(string) $targetId] ?? "Stack #{$targetId}")
            : ($this->websites[(string) $targetId] ?? "Website #{$targetId}");

        $secret = bin2hex(random_bytes(24));

        DB::table('rivo_github_deployments')->insert([
            'connection_id' => $this->selectedConnectionId !== '' ? (int) $this->selectedConnectionId : null,
            'server_id' => 1,
            'target_type' => $this->targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'repo_full_name' => trim($this->repoFullName),
            'branch' => trim($this->branch) ?: 'main',
            'deploy_path' => trim($this->deployPath),
            'build_command' => trim($this->buildCommand),
            'webhook_secret_encrypted' => Crypt::encryptString($secret),
            'last_status' => 'idle',
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->repoFullName = '';
        $this->deployPath = '';
        $this->buildCommand = '';
        $this->reloadAll();

        Notification::make()
            ->title('GitHub Auto-Deploy Verknüpfung angelegt')
            ->success()
            ->send();
    }

    public function registerWebhookOnGitHub(int $deploymentId): void
    {
        $dep = DB::table('rivo_github_deployments')->where('id', $deploymentId)->first();
        if (! $dep || ! $dep->connection_id) {
            Notification::make()->title('Bitte zuerst ein GitHub-Konto verbinden')->warning()->send();

            return;
        }

        $conn = DB::table('rivo_github_connections')->where('id', (int) $dep->connection_id)->first();
        if (! $conn) {
            return;
        }

        $token = Crypt::decryptString((string) $conn->token_encrypted);
        $secret = Crypt::decryptString((string) $dep->webhook_secret_encrypted);
        $webhookUrl = url('/api/v1/github/webhooks/' . $deploymentId);

        $res = app(GitHubApiClient::class)->registerWebhook($token, (string) $dep->repo_full_name, $webhookUrl, $secret);
        if (! $res['ok']) {
            Notification::make()->title('GitHub-Webhook konnte nicht angelegt werden')->body($res['error'])->danger()->send();

            return;
        }

        DB::table('rivo_github_deployments')->where('id', $deploymentId)->update([
            'github_hook_id' => $res['hook_id'],
            'updated_at' => now(),
        ]);

        $this->reloadAll();
        Notification::make()
            ->title("Webhook automatisch bei GitHub registriert (Hook #{$res['hook_id']})")
            ->success()
            ->send();
    }

    public function provisionDeployKey(int $deploymentId): void
    {
        $dep = DB::table('rivo_github_deployments')->where('id', $deploymentId)->first();
        if (! $dep) {
            return;
        }

        $client = app(GitHubApiClient::class);
        $kp = $client->generateSshDeployKeyPair('rivocp-' . $dep->repo_full_name);

        DB::table('rivo_github_deployments')->where('id', $deploymentId)->update([
            'deploy_key_public' => $kp['public'],
            'deploy_key_private_encrypted' => Crypt::encryptString($kp['private']),
            'updated_at' => now(),
        ]);

        $msg = 'RSA-4096 SSH Deploy Key generiert und verschlüsselt gespeichert.';
        if ($dep->connection_id) {
            $conn = DB::table('rivo_github_connections')->where('id', (int) $dep->connection_id)->first();
            if ($conn) {
                $token = Crypt::decryptString((string) $conn->token_encrypted);
                $res = $client->registerDeployKey($token, (string) $dep->repo_full_name, 'RivoCP Deploy Key', $kp['public']);
                $msg = $res['ok']
                    ? "SSH Deploy Key generiert & automatisch bei GitHub eingetragen (Key #{$res['key_id']})."
                    : "SSH Deploy Key generiert (GitHub-Auto-Upload: {$res['error']}).";
            }
        }

        $this->reloadAll();
        Notification::make()->title('SSH Deploy Key bereit')->body($msg)->success()->send();
    }

    public function triggerManualDeploy(int $deploymentId): void
    {
        $dep = DB::table('rivo_github_deployments')->where('id', $deploymentId)->first();
        if (! $dep) {
            return;
        }

        app(GitHubWebhookProcessor::class)->queueDeployment($dep, '', 'Manual trigger from Panel', 'manual');
        $this->reloadAll();
        Notification::make()->title("Deployment für {$dep->repo_full_name} eingereiht")->success()->send();
    }

    public function deleteDeployment(int $deploymentId): void
    {
        DB::table('rivo_github_deployments')->where('id', $deploymentId)->delete();
        $this->reloadAll();
        Notification::make()->title('Auto-Deploy Verknüpfung gelöscht')->warning()->send();
    }
}
