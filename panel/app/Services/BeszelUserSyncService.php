<?php

namespace App\Services;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Locks down Beszel (PocketBase) public registration and synchronizes
 * active RivoCP administrators as the sole allowed Beszel accounts.
 */
class BeszelUserSyncService
{
    public const SUPERUSER_CRED_FILE = '/etc/rivocpd/beszel-superuser.json';

    /**
     * Synchronize active RivoCP admins into Beszel and disable public registration.
     *
     * @return array{ok: bool, created: int, kept: int, removed: int, registration_locked: bool, error: ?string}
     */
    public function sync(IntegratedService $service, bool $disableRegistration = true, bool $pruneNonRivoUsers = true): array
    {
        $baseUrl = rtrim((string) $service->base_url, '/');
        if ($baseUrl === '') {
            return $this->fail('Beszel Hub URL is empty.');
        }

        $creds = $this->resolveSuperuserCredentials($service);
        if ($creds === null) {
            return $this->fail('Beszel superuser credentials are not configured.');
        }

        try {
            $http = Http::timeout(5)->withoutVerifying()->acceptJson();

            $authRes = $http->post($baseUrl . '/api/collections/_superusers/auth-with-password', [
                    'identity' => $creds['email'],
                    'password' => $creds['password'],
                ]);

            if (! $authRes->successful() || ! is_string($authRes->json('token'))) {
                return $this->fail('Beszel superuser authentication failed (HTTP ' . $authRes->status() . ').');
            }

            $token = (string) $authRes->json('token');
            $headers = ['Authorization' => 'Bearer ' . $token];

            // 1. Disable public user registration in PocketBase (createRule = null)
            $registrationLocked = false;
            if ($disableRegistration) {
                $patchRes = Http::timeout(5)
                    ->withoutVerifying()
                    ->withHeaders($headers)
                    ->acceptJson()
                    ->patch($baseUrl . '/api/collections/users', [
                        'createRule' => null,
                    ]);
                $registrationLocked = $patchRes->successful();
            }

            // 2. Fetch existing Beszel users
            $listRes = Http::timeout(5)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->acceptJson()
                ->get($baseUrl . '/api/collections/users/records', ['perPage' => 200]);

            if (! $listRes->successful()) {
                return $this->fail('Failed to list Beszel users (HTTP ' . $listRes->status() . ').');
            }

            $existingByEmail = [];
            foreach ((array) $listRes->json('items', []) as $item) {
                if (is_array($item) && ! empty($item['email']) && ! empty($item['id'])) {
                    $existingByEmail[strtolower((string) $item['email'])] = (string) $item['id'];
                }
            }

            // 3. Synchronize active RivoCP admins
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'rivocp.local';
            $secret = $service->getDecryptedSecret() ?: (string) config('app.key');
            $rivoAdmins = RivoUser::query()
                ->where('typ', 'admin')
                ->where('active', 1)
                ->get();

            $allowedEmails = [];
            $created = 0;
            $kept = 0;

            foreach ($rivoAdmins as $admin) {
                $email = $this->emailForUser($admin, $host);
                $allowedEmails[$email] = true;

                if (isset($existingByEmail[$email])) {
                    $kept++;
                    continue;
                }

                $derivedPassword = $this->derivedPassword($admin, $email, $secret);
                $createRes = Http::timeout(5)
                    ->withoutVerifying()
                    ->withHeaders($headers)
                    ->acceptJson()
                    ->post($baseUrl . '/api/collections/users/records', [
                        'email' => $email,
                        'password' => $derivedPassword,
                        'passwordConfirm' => $derivedPassword,
                        'role' => 'admin',
                        'verified' => true,
                    ]);

                if ($createRes->successful()) {
                    $created++;
                }
            }

            // 4. Prune non-RivoCP users so ONLY RivoCP users exist in Beszel
            $removed = 0;
            if ($pruneNonRivoUsers) {
                foreach ($existingByEmail as $email => $recordId) {
                    if (isset($allowedEmails[$email])) {
                        continue;
                    }
                    $delRes = Http::timeout(5)
                        ->withoutVerifying()
                        ->withHeaders($headers)
                        ->delete($baseUrl . '/api/collections/users/records/' . rawurlencode($recordId));
                    if ($delRes->successful()) {
                        $removed++;
                    }
                }
            }

            return [
                'ok' => true,
                'created' => $created,
                'kept' => $kept,
                'removed' => $removed,
                'registration_locked' => $registrationLocked,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }
    }

    /**
     * Authenticate the RivoCP admin against Beszel (auto-syncing on first login) and return
     * the PocketBase `{token, record}` payload for seamless zero-login-prompt iframe SSO.
     *
     * @return array{token: string, record: array<string, mixed>}|null
     */
    public function issueSessionPayload(IntegratedService $service, RivoUser $user): ?array
    {
        if (! $user->isAdmin()) {
            return null;
        }

        $baseUrl = rtrim((string) $service->base_url, '/');
        if ($baseUrl === '') {
            return null;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'rivocp.local';
        $secret = $service->getDecryptedSecret() ?: (string) config('app.key');
        $email = $this->emailForUser($user, $host);
        $password = $this->derivedPassword($user, $email, $secret);

        $attempt = function () use ($baseUrl, $email, $password): ?array {
            try {
                $res = Http::timeout(4)
                    ->withoutVerifying()
                    ->acceptJson()
                    ->post($baseUrl . '/api/collections/users/auth-with-password', [
                        'identity' => $email,
                        'password' => $password,
                    ]);
                if ($res->successful() && is_string($res->json('token')) && is_array($res->json('record'))) {
                    return [
                        'token' => (string) $res->json('token'),
                        'record' => (array) $res->json('record'),
                    ];
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        };

        $session = $attempt();
        if ($session !== null) {
            return $session;
        }

        // Auto-sync user into Beszel (e.g. first launch or email changed in profile) and retry once
        $syncRes = $this->sync($service);
        if (! $syncRes['ok']) {
            return null;
        }

        return $attempt();
    }

    public function emailForUser(RivoUser $user, string $fallbackHost): string
    {
        $profileEmail = strtolower(trim((string) ($user->email ?? '')));
        if ($profileEmail !== '' && filter_var($profileEmail, FILTER_VALIDATE_EMAIL)) {
            return $profileEmail;
        }

        $username = strtolower(trim((string) $user->username));
        if (str_contains($username, '@')) {
            return $username;
        }
        $safeUser = preg_replace('/[^a-z0-9._-]/', '', $username) ?: ('user' . $user->userid);
        return $safeUser . '@' . strtolower($fallbackHost);
    }

    public function derivedPassword(RivoUser $user, string $email, string $secret): string
    {
        return 'Rv!' . substr(hash_hmac('sha256', "beszel-user:{$user->userid}:{$email}", $secret), 0, 28);
    }

    /**
     * @return array{email: string, password: string}|null
     */
    public function resolveSuperuserCredentials(IntegratedService $service): ?array
    {
        $cfg = is_array($service->config_json) ? $service->config_json : [];
        if (! empty($cfg['superuser_email']) && ! empty($cfg['superuser_password_encrypted'])) {
            try {
                return [
                    'email' => (string) $cfg['superuser_email'],
                    'password' => Crypt::decryptString((string) $cfg['superuser_password_encrypted']),
                ];
            } catch (\Throwable) {
                // Fall through to local credential file
            }
        }

        if (is_file(self::SUPERUSER_CRED_FILE) && is_readable(self::SUPERUSER_CRED_FILE)) {
            $raw = json_decode((string) file_get_contents(self::SUPERUSER_CRED_FILE), true);
            if (is_array($raw) && ! empty($raw['email']) && ! empty($raw['password'])) {
                return [
                    'email' => (string) $raw['email'],
                    'password' => (string) $raw['password'],
                ];
            }
        }

        return null;
    }

    /**
     * @return array{ok: bool, created: int, kept: int, removed: int, registration_locked: bool, error: ?string}
     */
    private function fail(string $message): array
    {
        return [
            'ok' => false,
            'created' => 0,
            'kept' => 0,
            'removed' => 0,
            'registration_locked' => false,
            'error' => $message,
        ];
    }
}
