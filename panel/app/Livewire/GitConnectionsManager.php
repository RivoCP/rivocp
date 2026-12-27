<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\GitHub\Services\GitHubApiClient;

class GitConnectionsManager extends Component
{
    public ?int $ownerUserId = null;

    public string $connLabel = '';

    public string $connToken = '';

    /** @var array<int, array<string, mixed>> */
    public array $connections = [];

    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
    }

    public function mount(?int $ownerUserId = null): void
    {
        $this->ownerUserId = $ownerUserId;
        $this->reload();
    }

    protected function resolvedOwnerUserId(): int
    {
        $user = auth()->user();
        if ($user?->isAdmin() && $this->ownerUserId && $this->ownerUserId > 0) {
            return $this->ownerUserId;
        }

        return (int) (auth()->id() ?? 0);
    }

    public function reload(): void
    {
        $this->connections = [];
        $ownerId = $this->resolvedOwnerUserId();
        if ($ownerId <= 0 || ! Schema::hasTable('rivo_github_connections')) {
            return;
        }

        foreach (DB::table('rivo_github_connections')->where('sys_userid', $ownerId)->orderByDesc('id')->get() as $row) {
            $this->connections[] = [
                'id' => (int) $row->id,
                'label' => (string) $row->label,
                'github_login' => (string) $row->github_login,
                'repo_count' => (int) $row->repo_count,
                'last_synced_at' => (string) ($row->last_synced_at ?: '—'),
            ];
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
        $ownerId = $this->resolvedOwnerUserId();

        DB::table('rivo_github_connections')->insert([
            'sys_userid' => $ownerId,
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
        $this->reload();

        Notification::make()
            ->title("GitHub-Konto @{$check['login']} verbunden (" . count($repos) . ' Repos geladen)')
            ->success()
            ->send();
    }

    public function syncConnection(int $id): void
    {
        $ownerId = $this->resolvedOwnerUserId();
        $row = DB::table('rivo_github_connections')
            ->where('id', $id)
            ->where('sys_userid', $ownerId)
            ->first();
        if (! $row) {
            return;
        }

        try {
            $token = Crypt::decryptString((string) $row->token_encrypted);
        } catch (\Throwable) {
            return;
        }

        $repos = app(GitHubApiClient::class)->listRepositories($token);
        DB::table('rivo_github_connections')
            ->where('id', $id)
            ->where('sys_userid', $ownerId)
            ->update([
                'repos_cache_json' => json_encode($repos),
                'repo_count' => count($repos),
                'last_synced_at' => now(),
                'updated_at' => now(),
            ]);

        $this->reload();
        Notification::make()->title(count($repos) . ' Repositories synchronisiert')->success()->send();
    }

    public function deleteConnection(int $id): void
    {
        $ownerId = $this->resolvedOwnerUserId();
        DB::table('rivo_github_connections')
            ->where('id', $id)
            ->where('sys_userid', $ownerId)
            ->delete();
        $this->reload();
        Notification::make()->title('GitHub-Konto getrennt')->warning()->send();
    }

    public function render()
    {
        return view('livewire.git-connections-manager');
    }
}
