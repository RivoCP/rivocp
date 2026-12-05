<?php

namespace App\Services;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

/**
 * Issues short-lived, single-use HMAC-SHA256 SSO handoff URLs for
 * SnappyMail Webmail (per-mailbox) and Beszel Monitoring Hub (Admin-only).
 */
class IntegratedServiceSso
{
    public function rotateSecret(IntegratedService $service): string
    {
        $secret = bin2hex(random_bytes(32));
        $service->setPlainSecret($secret);
        $service->save();

        return $secret;
    }

    /**
     * Build a short-lived HMAC-SHA256 signed SSO launch URL for SnappyMail (/webmail/rivocp-sso.php).
     */
    public function issueSnappyMailSsoUrl(IntegratedService $service, string $email, int $ttlSeconds = 60): string
    {
        if ($service->service_key !== 'snappymail' || $service->enabled !== 'y') {
            throw new InvalidArgumentException('SnappyMail integration is not enabled.');
        }

        $email = trim(strtolower($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid mailbox email address.');
        }

        $baseUrl = $this->validateBaseUrl((string) $service->base_url);
        $secret = $this->ensureSecret($service);

        $payload = [
            'svc' => 'snappymail',
            'email' => $email,
            'exp' => time() + max(15, min(300, $ttlSeconds)),
            'nonce' => bin2hex(random_bytes(12)),
        ];

        return $this->signUrl($baseUrl . '/rivocp-sso.php', $payload, $secret);
    }

    /**
     * Build an Admin-only HMAC-SHA256 signed SSO launch URL for Beszel Monitoring Hub.
     */
    public function issueBeszelSsoUrl(IntegratedService $service, RivoUser $user, int $ttlSeconds = 60): string
    {
        if ($user->typ !== 'admin') {
            throw new AuthorizationException('Beszel monitoring SSO is restricted to administrators.');
        }

        if ($service->service_key !== 'beszel' || $service->enabled !== 'y') {
            throw new InvalidArgumentException('Beszel monitoring integration is not enabled.');
        }

        $baseUrl = $this->validateBaseUrl((string) $service->base_url);
        $secret = $this->ensureSecret($service);

        $payload = [
            'svc' => 'beszel',
            'user' => (string) $user->username,
            'role' => 'admin',
            'exp' => time() + max(15, min(300, $ttlSeconds)),
            'nonce' => bin2hex(random_bytes(12)),
        ];

        return $this->signUrl($baseUrl, $payload, $secret);
    }

    /**
     * Verify a signed payload + signature pair (used by tests & SSO bridges).
     *
     * @return array<string, mixed>|null
     */
    public function verifySignedPayload(string $encodedPayload, string $signature, string $secret): ?array
    {
        if ($encodedPayload === '' || $signature === '' || $secret === '') {
            return null;
        }

        $expected = hash_hmac('sha256', $encodedPayload, $secret);
        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $raw = base64_decode(strtr($encodedPayload, '-_', '+/'), true);
        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ((int) ($data['exp'] ?? 0)) < time()) {
            return null;
        }

        return $data;
    }

    private function ensureSecret(IntegratedService $service): string
    {
        $secret = $service->getDecryptedSecret();
        if ($secret === '') {
            $secret = $this->rotateSecret($service);
        }

        return $secret;
    }

    private function validateBaseUrl(string $url): string
    {
        $trimmed = rtrim(trim($url), '/');
        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            throw new InvalidArgumentException('Base URL must be a valid http(s) URL.');
        }

        return $trimmed;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signUrl(string $endpoint, array $payload, string $secret): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $encoded = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, $secret);
        $sep = str_contains($endpoint, '?') ? '&' : '?';

        return $endpoint . $sep . 'rivocp_sso=' . rawurlencode($encoded) . '&sig=' . rawurlencode($sig);
    }
}
