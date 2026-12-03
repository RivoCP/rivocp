<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Support\Facades\Hash;

class IspconfigUserProvider extends EloquentUserProvider
{
    public function validateCredentials(UserContract $user, array $credentials): bool
    {
        if (! $user->active) {
            return false;
        }

        $plain = (string) ($credentials['password'] ?? '');
        $stored = (string) $user->getAuthPassword();

        if ($plain === '' || $stored === '') {
            return false;
        }

        // Standard bcrypt / argon2 hashes via Laravel Hasher
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return Hash::check($plain, $stored);
        }

        // Legacy ISPConfig crypt() hashes ($6$rounds=5000$..., $1$...)
        if (str_starts_with($stored, '$')) {
            $computed = crypt($plain, $stored);

            return is_string($computed) && hash_equals($stored, $computed);
        }

        return false;
    }
}
