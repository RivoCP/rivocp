<?php

namespace App\Services;

use App\Models\TurnstileSetting;
use App\Support\DnsModeResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Models\DnsProvider;

/**
 * Automatically provisions a Cloudflare Turnstile widget for the RivoCP panel hostname
 * using the active Cloudflare DnsProvider API token and persists the encrypted secret
 * into `rivo_turnstile_settings`.
 */
class CloudflareTurnstileProvisioner
{
    public const CF_API_BASE = 'https://api.cloudflare.com/client/v4';

    /**
     * @return array{ok: bool, site_key: ?string, hostname: string, message: string}
     */
    public function provisionForPanel(?DnsProvider $provider = null, ?string $panelHost = null): array
    {
        $host = strtolower(trim((string) ($panelHost ?: parse_url((string) config('app.url'), PHP_URL_HOST))));
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
            $host = strtolower(trim((string) request()?->getHost()));
        }

        if ($host === '') {
            return $this->fail($host, 'Konnte den Panel-Hostnamen nicht ermitteln.');
        }

        if (! Schema::hasTable('rivo_turnstile_settings')) {
            return $this->fail($host, 'Tabelle rivo_turnstile_settings fehlt.');
        }

        $provider = $provider ?? DnsModeResolver::activeCloudflareProvider();
        if (! $provider) {
            return $this->fail($host, 'Kein aktiver Cloudflare DNS-Anbieter mit API-Token gefunden.');
        }

        $token = trim($provider->decryptedToken());
        if ($token === '') {
            return $this->fail($host, 'Cloudflare API-Token ist leer.');
        }

        $accountId = trim((string) ($provider->account_id ?? ''));
        if ($accountId === '') {
            $accountId = $this->resolveAccountId($token);
            if ($accountId !== '' && Schema::hasColumn('rivo_dns_providers', 'account_id')) {
                $provider->account_id = $accountId;
                $provider->save();
            }
        }

        if ($accountId === '') {
            return $this->fail($host, 'Cloudflare Account-ID konnte nicht automatisch ermittelt werden — bitte unter DNS & Cloudflare eintragen.');
        }

        try {
            $resp = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post(self::CF_API_BASE . "/accounts/{$accountId}/challenges/widgets", [
                    'name' => "RivoCP Panel ({$host})",
                    'domains' => [$host],
                    'mode' => 'managed',
                ]);

            $body = $resp->json();
            if (! $resp->successful() || empty($body['success'])) {
                $errCode = (int) ($body['errors'][0]['code'] ?? $resp->status());
                $errMsg = (string) ($body['errors'][0]['message'] ?? ('HTTP ' . $resp->status()));
                if ($resp->status() === 403 || $errCode === 10000 || str_contains(strtolower($errMsg), 'auth')) {
                    return $this->fail($host, 'Cloudflare API-Token benötigt zusätzlich die Berechtigung „Account → Turnstile:Edit“ (erweiterbar unter dash.cloudflare.com/profile/api-tokens).');
                }

                return $this->fail($host, "Cloudflare Turnstile API Fehler: {$errMsg}");
            }

            $result = (array) ($body['result'] ?? []);
            $siteKey = trim((string) ($result['sitekey'] ?? ''));
            $secret = trim((string) ($result['secret'] ?? ''));

            if ($siteKey === '' || $secret === '') {
                return $this->fail($host, 'Cloudflare API lieferte keinen gültigen Sitekey/Secret zurück.');
            }

            $setting = TurnstileSetting::query()->firstOrNew(['id' => 1]);
            $setting->id = 1;
            $setting->enabled = 'y';
            $setting->site_key = $siteKey;
            $setting->setSecretKey($secret);
            $setting->allowed_hostnames = $host;
            $setting->mode = 'managed';
            $setting->theme = 'auto';
            $setting->updated_by = (string) (auth()->user()?->username ?? 'system');
            $setting->updated_at = now();
            $setting->save();

            return [
                'ok' => true,
                'site_key' => $siteKey,
                'hostname' => $host,
                'message' => "Turnstile automatisch für {$host} eingerichtet (Sitekey: {$siteKey}).",
            ];
        } catch (\Throwable $e) {
            return $this->fail($host, 'Netzwerkfehler bei Cloudflare Turnstile API: ' . $e->getMessage());
        }
    }

    private function resolveAccountId(string $token): string
    {
        try {
            $resp = Http::timeout(8)
                ->withToken($token)
                ->acceptJson()
                ->get(self::CF_API_BASE . '/accounts', ['per_page' => 5]);

            if (! $resp->successful() || empty($resp->json('success'))) {
                return '';
            }

            $accounts = (array) $resp->json('result', []);
            if (count($accounts) >= 1 && ! empty($accounts[0]['id'])) {
                return (string) $accounts[0]['id'];
            }
        } catch (\Throwable) {
            // Fall through to /zones lookup
        }

        // Fallback: Zone-scoped tokens always expose account.id on /zones without needing Account:Read
        try {
            $zResp = Http::timeout(8)
                ->withToken($token)
                ->acceptJson()
                ->get(self::CF_API_BASE . '/zones', ['per_page' => 1]);

            if ($zResp->successful() && ! empty($zResp->json('success'))) {
                $zones = (array) $zResp->json('result', []);
                $accId = trim((string) ($zones[0]['account']['id'] ?? ''));
                if ($accId !== '') {
                    return $accId;
                }
            }
        } catch (\Throwable) {
            return '';
        }

        return '';
    }

    /**
     * @return array{ok: bool, site_key: ?string, hostname: string, message: string}
     */
    private function fail(string $host, string $message): array
    {
        return [
            'ok' => false,
            'site_key' => null,
            'hostname' => $host,
            'message' => $message,
        ];
    }
}
