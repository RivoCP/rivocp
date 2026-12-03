<?php

namespace App\Observers;

use App\Models\DnsRecord;
use App\Models\DnsZone;

class DnsRecordObserver
{
    public function saved(DnsRecord $record): void
    {
        $this->bumpZoneSerial((int) $record->zone);
    }

    public function deleted(DnsRecord $record): void
    {
        $this->bumpZoneSerial((int) $record->zone);
    }

    private function bumpZoneSerial(int $zoneId): void
    {
        if ($zoneId <= 0) {
            return;
        }

        $zone = DnsZone::withoutGlobalScopes()->where('id', $zoneId)->first();
        if (! $zone) {
            return;
        }

        $zone->serial = DnsZoneObserver::nextSerial((int) $zone->serial);
        $zone->save();
    }
}
