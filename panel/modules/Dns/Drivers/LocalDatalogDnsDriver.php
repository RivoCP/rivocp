<?php

namespace RivoCP\Dns\Drivers;

use App\Models\DnsZone;
use RivoCP\Dns\Contracts\DnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

/**
 * Native ISPConfig BIND9 / PowerDNS local driver (propagated via sys_datalog -> server.sh).
 */
class LocalDatalogDnsDriver implements DnsDriver
{
    public function __construct(private readonly string $engine = 'bind9') {}

    public function name(): string
    {
        return $this->engine;
    }

    public function supportedRecordTypes(): array
    {
        return ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA', 'PTR', 'TLSA', 'SSHFP', 'DS', 'NAPTR', 'HINFO', 'LOC', 'RP', 'DNAME'];
    }

    public function verify(DnsProvider $provider): array
    {
        return ['ok' => true, 'message' => strtoupper($this->engine) . ' local sys_datalog driver ready'];
    }

    public function syncZone(DnsProvider $provider, DnsZone $zone, DnsZoneBinding $binding): array
    {
        // Local BIND9/PowerDNS updates happen automatically via RecordsDatalog -> server.sh
        $zone->touch();

        return ['synced' => $zone->records()->count(), 'errors' => []];
    }
}
