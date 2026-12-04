<?php

namespace App\Console\Commands;

use App\Models\LoginToken;
use App\Models\RivoUser;
use Illuminate\Console\Command;

class GenerateUserLoginLink extends Command
{
    protected $signature = 'rivocp:user-login {username : Panel username} {--ttl=15 : Token validity in minutes (1-60)}';

    protected $description = 'Generate a single-use autologin URL for a RivoCP user (#6957)';

    public function handle(): int
    {
        $username = (string) $this->argument('username');
        $ttl = max(1, min(60, (int) $this->option('ttl')));

        $user = RivoUser::query()->where('username', $username)->where('active', 1)->first();
        if (! $user) {
            $this->error("Active user '{$username}' not found.");

            return self::FAILURE;
        }

        $plainToken = bin2hex(random_bytes(32));
        LoginToken::query()->create([
            'sys_user_id' => $user->userid,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes($ttl),
            'created_by' => 'cli',
        ]);

        $url = rtrim((string) config('app.url'), '/') . '/admin/login/token/' . $plainToken;
        $this->info("Single-use login link for '{$username}' (valid {$ttl} min):");
        $this->line($url);

        return self::SUCCESS;
    }
}
