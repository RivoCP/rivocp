<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Models\DnsProvider;

/**
 * Central two-track DNS mode detector:
 * - Track A (Cloudflare active): An active Cloudflare DnsProvider with a stored API token exists ->
 *   hide local BIND9 controls and manage all DNS cleanly through Cloudflare.
 * - Track B (Self-hosted BIND9): No Cloudflare token configured ->
 *   hide all Cloudflare UI controls/toggles and expose full local BIND9 self-management.
 */
final class DnsModeResolver
{
    public static function activeCloudflareProvider(): ?DnsProvider
    {
        if (! Schema::hasTable('rivo_dns_providers')) {
            return null;
        }

        $provider = DnsProvider::withoutGlobalScopes()
            ->where('driver', 'cloudflare')
            ->where('active', 'y')
            ->whereNotNull('api_token_encrypted')
            ->where('api_token_encrypted', '!=', '')
            ->first();

        return $provider instanceof DnsProvider ? $provider : null;
    }

    public static function isCloudflareActive(): bool
    {
        return self::activeCloudflareProvider() !== null;
    }
}
