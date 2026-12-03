<?php

namespace App\Observers;

use App\Models\DnsZone;
use App\Services\Provisioning\QuotaService;

class DnsZoneObserver
{
    public function creating(DnsZone $zone): void
    {
        app(QuotaService::class)->assertWithinLimit('limit_dns_zone', 'dns_soa');

        $zone->origin = self::ensureTrailingDot((string) $zone->origin);
        $zone->ns = self::ensureTrailingDot((string) $zone->ns);
        $zone->mbox = self::ensureTrailingDot(str_replace('@', '.', (string) $zone->mbox));

        if (empty($zone->serial)) {
            $zone->serial = self::nextSerial(0);
        }

        $zone->refresh = $zone->refresh ?: 7200;
        $zone->retry = $zone->retry ?: 540;
        $zone->expire = $zone->expire ?: 604800;
        $zone->minimum = $zone->minimum ?: 3600;
        $zone->ttl = $zone->ttl ?: 3600;
        $zone->active = $zone->active ?: 'Y';
    }

    public static function ensureTrailingDot(string $value): string
    {
        $value = trim($value);

        return ($value !== '' && ! str_ends_with($value, '.')) ? $value . '.' : $value;
    }

    public static function nextSerial(int $currentSerial): int
    {
        $todayPrefix = (int) (date('Ymd') . '01');

        if ($currentSerial >= $todayPrefix) {
            return $currentSerial + 1;
        }

        return $todayPrefix;
    }
}
