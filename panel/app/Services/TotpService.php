<?php

namespace App\Services;

use App\Models\IspconfigUser;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

/**
 * RFC 6238 TOTP Two-Factor Authentication for RivoCP (using pragmarx/google2fa).
 * Secrets are encrypted at rest via Laravel Crypt; recovery codes are SHA-256 hashed
 * and invalidated immediately upon single use.
 */
class TotpService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function otpAuthUrl(IspconfigUser $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl('RivoCP', (string) $user->username, $secret);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $clean = preg_replace('/\s+/', '', trim($code));
        if (! is_string($clean) || $clean === '') {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($secret, $clean, 1);
    }

    /**
     * Enable TOTP 2FA on the user and return 8 plaintext single-use recovery codes.
     *
     * @return array<int, string>
     */
    public function enableForUser(IspconfigUser $user, string $secret): array
    {
        $plainCodes = [];
        $hashedCodes = [];

        for ($i = 0; $i < 8; $i++) {
            $code = strtoupper(bin2hex(random_bytes(4)));
            $formatted = substr($code, 0, 4) . '-' . substr($code, 4, 4);
            $plainCodes[] = $formatted;
            $hashedCodes[] = hash('sha256', $formatted);
        }

        $user->otp_type = 'totp';
        $user->otp_data = json_encode([
            'enc_secret' => Crypt::encryptString($secret),
        ], JSON_THROW_ON_ERROR);
        $user->otp_recovery = json_encode($hashedCodes, JSON_THROW_ON_ERROR);
        $user->otp_attempts = 0;
        $user->save();

        return $plainCodes;
    }

    public function disableForUser(IspconfigUser $user): void
    {
        $user->otp_type = 'none';
        $user->otp_data = '';
        $user->otp_recovery = '';
        $user->otp_attempts = 0;
        $user->save();
    }

    public function verifyForUser(IspconfigUser $user, string $code): bool
    {
        $data = json_decode((string) $user->otp_data, true);
        if (is_array($data) && ! empty($data['enc_secret'])) {
            try {
                $secret = Crypt::decryptString((string) $data['enc_secret']);
                if ($this->verifyCode($secret, $code)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fall through to recovery code check
            }
        }

        // Single-use recovery code verification (immediately invalidated on match)
        $hashes = json_decode((string) $user->otp_recovery, true);
        if (is_array($hashes) && ! empty($hashes)) {
            $candidateHash = hash('sha256', strtoupper(trim($code)));
            foreach ($hashes as $idx => $storedHash) {
                if (is_string($storedHash) && hash_equals($storedHash, $candidateHash)) {
                    unset($hashes[$idx]);
                    $user->otp_recovery = json_encode(array_values($hashes), JSON_THROW_ON_ERROR);
                    $user->save();

                    return true;
                }
            }
        }

        return false;
    }
}
