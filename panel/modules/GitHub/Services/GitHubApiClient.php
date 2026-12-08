<?php

namespace RivoCP\GitHub\Services;

use Illuminate\Support\Facades\Http;

/**
 * Hardened GitHub REST API v3 client (strictly locked to https://api.github.com).
 */
class GitHubApiClient
{
    private const API_BASE = 'https://api.github.com';

    /**
     * Verify a Personal Access Token (Fine-Grained or Classic) against /user.
     *
     * @return array{ok: bool, login: string, name: string, error: string}
     */
    public function verifyToken(string $token): array
    {
        try {
            $resp = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'RivoCP-Panel',
                ])
                ->timeout(12)
                ->get(self::API_BASE . '/user');

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'login' => '',
                    'name' => '',
                    'error' => 'GitHub API HTTP ' . $resp->status() . ': ' . (string) ($resp->json('message') ?? 'Authentication failed'),
                ];
            }

            return [
                'ok' => true,
                'login' => (string) ($resp->json('login') ?? ''),
                'name' => (string) ($resp->json('name') ?? ''),
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'login' => '', 'name' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch up to 100 recently updated accessible repositories (public & private).
     *
     * @return array<int, array{full_name: string, default_branch: string, private: bool, html_url: string}>
     */
    public function listRepositories(string $token): array
    {
        try {
            $resp = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'RivoCP-Panel',
                ])
                ->timeout(15)
                ->get(self::API_BASE . '/user/repos', [
                    'sort' => 'updated',
                    'per_page' => 100,
                    'affiliation' => 'owner,collaborator,organization_member',
                ]);

            if (! $resp->successful() || ! is_array($resp->json())) {
                return [];
            }

            $repos = [];
            foreach ($resp->json() as $r) {
                if (! is_array($r) || empty($r['full_name'])) {
                    continue;
                }
                $repos[] = [
                    'full_name' => (string) $r['full_name'],
                    'default_branch' => (string) ($r['default_branch'] ?? 'main'),
                    'private' => (bool) ($r['private'] ?? false),
                    'html_url' => (string) ($r['html_url'] ?? ''),
                ];
            }

            return $repos;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Automatically create a push webhook on a GitHub repository.
     *
     * @return array{ok: bool, hook_id: ?int, error: string}
     */
    public function registerWebhook(string $token, string $ownerRepo, string $webhookUrl, string $secret): array
    {
        if (! preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $ownerRepo)) {
            return ['ok' => false, 'hook_id' => null, 'error' => 'Ungültiges Repository-Format (erwartet: owner/repo).'];
        }

        try {
            $resp = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'RivoCP-Panel',
                ])
                ->timeout(15)
                ->post(self::API_BASE . "/repos/{$ownerRepo}/hooks", [
                    'name' => 'web',
                    'active' => true,
                    'events' => ['push'],
                    'config' => [
                        'url' => $webhookUrl,
                        'content_type' => 'json',
                        'secret' => $secret,
                        'insecure_ssl' => '0',
                    ],
                ]);

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'hook_id' => null,
                    'error' => 'GitHub HTTP ' . $resp->status() . ': ' . (string) ($resp->json('message') ?? 'Webhook creation failed'),
                ];
            }

            return [
                'ok' => true,
                'hook_id' => (int) ($resp->json('id') ?? 0) ?: null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'hook_id' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Register a read-only SSH Deploy Key on a GitHub repository.
     *
     * @return array{ok: bool, key_id: ?int, error: string}
     */
    public function registerDeployKey(string $token, string $ownerRepo, string $title, string $publicKey): array
    {
        if (! preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $ownerRepo)) {
            return ['ok' => false, 'key_id' => null, 'error' => 'Ungültiges Repository-Format.'];
        }

        try {
            $resp = Http::withToken($token)
                ->withHeaders([
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'RivoCP-Panel',
                ])
                ->timeout(15)
                ->post(self::API_BASE . "/repos/{$ownerRepo}/keys", [
                    'title' => $title,
                    'key' => trim($publicKey),
                    'read_only' => true,
                ]);

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'key_id' => null,
                    'error' => 'GitHub HTTP ' . $resp->status() . ': ' . (string) ($resp->json('message') ?? 'Deploy key failed'),
                ];
            }

            return [
                'ok' => true,
                'key_id' => (int) ($resp->json('id') ?? 0) ?: null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'key_id' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Generate a fresh RSA-4096 SSH deploy keypair natively in PHP (no shell exec required).
     *
     * @return array{public: string, private: string}
     */
    public function generateSshDeployKeyPair(string $comment = 'rivocp-deploy'): array
    {
        $cfg = [
            'private_key_bits' => 4096,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $res = @openssl_pkey_new($cfg);
        if (! $res) {
            foreach ([
                dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
                dirname(PHP_BINARY) . '/openssl.cnf',
                '/etc/ssl/openssl.cnf',
            ] as $cnf) {
                if (is_file($cnf)) {
                    $cfg['config'] = $cnf;
                    $res = @openssl_pkey_new($cfg);
                    if ($res) {
                        break;
                    }
                }
            }
        }

        if (! $res) {
            throw new \RuntimeException('Failed to generate RSA-4096 deploy keypair.');
        }

        openssl_pkey_export($res, $privatePem, null, $cfg);
        $details = openssl_pkey_get_details($res);
        $n = (string) ($details['rsa']['n'] ?? '');
        $e = (string) ($details['rsa']['e'] ?? '');

        $pack = static function (string $data): string {
            if ($data !== '' && (ord($data[0]) & 0x80)) {
                $data = "\x00" . $data;
            }

            return pack('N', strlen($data)) . $data;
        };

        $blob = pack('N', 7) . 'ssh-rsa' . $pack($e) . $pack($n);
        $sshPub = 'ssh-rsa ' . base64_encode($blob) . ' ' . preg_replace('/[^a-zA-Z0-9._@-]/', '', $comment);

        return [
            'public' => $sshPub,
            'private' => (string) $privatePem,
        ];
    }
}
