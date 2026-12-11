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
    public string $connLabel = '';

    public string $connToken = '';

    /** @var array<int, array<string, mixed>> */
    public array $connections = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->reload();
    }

    public function reload(): void
    {
        $this->connections = [];
        if (! Schema::hasTable('rivo_github_connections')) {
            return;
        }

        foreach (DB::table('rivo_github_connections')->orderByDesc('id')->get() as $row) {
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
        $this->reload();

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
            return;
        }

        $repos = app(GitHubApiClient::class)->listRepositories($token);
        DB::table('rivo_github_connections')->where('id', $id)->update([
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
        DB::table('rivo_github_connections')->where('id', $id)->delete();
        $this->reload();
        Notification::make()->title('GitHub-Konto getrennt')->warning()->send();
    }

    public function render()
    {
        return view('livewire.git-connections-manager');
    }
}
