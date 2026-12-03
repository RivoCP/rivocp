<?php

namespace RivoCP\Dns\Contracts;

use App\Models\DnsZone;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

/**
 * Pluggable DNS Engine Contract (BIND9, PowerDNS, Cloudflare).
 */
interface DnsDriver
{
    public function name(): string;

    /**
     * @return array<int, string>
     */
    public function supportedRecordTypes(): array;

    /**
     * Verify provider credentials / connectivity.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(DnsProvider $provider): array;

    /**
     * Synchronize all records of a local DnsZone to the external provider.
     *
     * @return array{synced: int, errors: array<int, string>}
     */
    public function syncZone(DnsProvider $provider, DnsZone $zone, DnsZoneBinding $binding): array;
}
