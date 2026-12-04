<?php

namespace App\Services;

use App\Models\TurnstileSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Canonical server-side Cloudflare Turnstile Siteverify service.
 *
 * Reads configuration from `rivo_turnstile_settings` (UI-managed, encrypted secret)
 * with fallback to environment variables (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET`,
 * `TURNSTILE_HOSTNAMES`). Always fails closed on network or validation errors.
 */
class TurnstileService
{
    public const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isEnabled(): bool
    {
        $cfg = $this->resolvedConfig();

        return $cfg['enabled'] && $cfg['site_key'] !== '' && $cfg['secret_key'] !== '';
    }

    public function siteKey(): string
    {
        return $this->resolvedConfig()['site_key'];
    }

    public function theme(): string
    {
        return $this->resolvedConfig()['theme'];
    }

    /**
     * @return array{enabled: bool, site_key: string, secret_key: string, allowed_hostnames: array<int, string>, theme: string, mode: string}
     */
    public function resolvedConfig(): array
    {
        $record = null;
        try {
            if (Schema::hasTable('rivo_turnstile_settings')) {
                $record = TurnstileSetting::query()->find(1);
            }
        } catch (\Throwable) {
            $record = null;
        }

        if ($record !== null) {
            $hostnames = $this->parseHostnames($record->allowed_hostnames);

            return [
                'enabled' => $record->enabled === 'y',
                'site_key' => trim((string) $record->site_key),
                'secret_key' => $record->getSecretKey(),
                'allowed_hostnames' => $hostnames,
                'theme' => in_array($record->theme, ['auto', 'light', 'dark'], true) ? $record->theme : 'auto',
                'mode' => in_array($record->mode, ['managed', 'non-interactive', 'invisible'], true) ? $record->mode : 'managed',
            ];
        }

        $envSiteKey = trim((string) env('TURNSTILE_SITE_KEY', ''));
        $envSecret = trim((string) env('TURNSTILE_SECRET', ''));
        $envHostnames = $this->parseHostnames((string) env('TURNSTILE_HOSTNAMES', ''));

        return [
            'enabled' => $envSiteKey !== '' && $envSecret !== '',
            'site_key' => $envSiteKey,
            'secret_key' => $envSecret,
            'allowed_hostnames' => $envHostnames,
            'theme' => 'auto',
            'mode' => 'managed',
        ];
    }

    /**
     * Verifies a single-use Turnstile token against Cloudflare's Siteverify API.
     * Enforces `success === true`, expected `action`, and approved `hostname` allowlist.
     */
    public function verify(?string $token, string $expectedAction = 'login', ?string $remoteIp = null, ?string $requestHost = null): bool
    {
        $cfg = $this->resolvedConfig();
        if (! $cfg['enabled']) {
            return true;
        }

        if (! is_string($token) || $token === '' || strlen($token) > 2048 || $cfg['secret_key'] === '') {
            return false;
        }

        $allowedHosts = $cfg['allowed_hostnames'];
        if (empty($allowedHosts) && $requestHost) {
            $allowedHosts = [strtolower(trim($requestHost))];
        }
        if (empty($allowedHosts)) {
            return false;
        }

        try {
            $payload = [
                'secret' => $cfg['secret_key'],
                'response' => $token,
            ];
            if ($remoteIp) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post(self::SITEVERIFY_URL, $payload);

            if (! $response->successful()) {
                return false;
            }

            $result = $response->json();
            if (! is_array($result) || ($result['success'] ?? false) !== true) {
                return false;
            }

            if ($expectedAction !== '' && (($result['action'] ?? '') !== $expectedAction)) {
                return false;
            }

            $returnedHost = strtolower(trim((string) ($result['hostname'] ?? '')));
            if ($returnedHost === '' || ! in_array($returnedHost, $allowedHosts, true)) {
                return false;
            }

            return true;
        } catch (\Throwable) {
            // Fail closed on network/parsing errors
            return false;
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseHostnames(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (string $h) => strtolower(trim($h)),
            preg_split('/[\r\n,]+/', $raw) ?: []
        ))));
    }
}
