<?php

namespace App\Services\Provisioning;

/**
 * Generates ISPConfig & Dovecot compatible SHA512-CRYPT password hashes
 * without double-hashing already encoded passwords.
 */
class PasswordHasher
{
    public static function isHashed(string $value): bool
    {
        if ($value === '') {
            return true;
        }

        return (bool) preg_match('/^(\$[156]\$|\$2[aby]\$|\$argon2|\{[A-Z0-9-]+\})/', $value);
    }

    public static function cryptSha512(string $plain): string
    {
        if (self::isHashed($plain)) {
            return $plain;
        }

        $alphabet = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $salt = '';
        $bytes = random_bytes(16);
        for ($i = 0; $i < 16; $i++) {
            $salt .= $alphabet[ord($bytes[$i]) % 64];
        }

        $hashed = crypt($plain, '$6$rounds=5000$' . $salt . '$');

        if (! is_string($hashed) || strlen($hashed) < 20) {
            return password_hash($plain, PASSWORD_DEFAULT);
        }

        return $hashed;
    }
}
