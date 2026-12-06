<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Models\DnsProvider;

/**
 * Central two-track DNS mode detector:
 * - Track A (Cloudflare active): An active Cloudflare DnsProvider with a non-empty API token exists ->
 *   hide local BIND9 controls and manage all DNS cleanly through Cloudflare.
 * - Track B (Self-hosted BIND9): No Cloudflare token configured ->
 *   hide all Cloudflare UI controls/toggles and expose full local BIND9 self-management.
 */
final class DnsModeResolver
{
    public static function activeCloudflareProvider(): ?DnsProvider
    {
        try {
            if (! Schema::hasTable('rivo_dns_providers')) {
                return null;
            }

            $providers = DnsProvider::withoutGlobalScopes()
                ->where('driver', 'cloudflare')
                ->where('active', 'y')
                ->get();

            foreach ($providers as $provider) {
                if ($provider instanceof DnsProvider && trim($provider->decryptedToken()) !== '') {
                    return $provider;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public static function isCloudflareActive(): bool
    {
        return self::activeCloudflareProvider() !== null;
    }
}
