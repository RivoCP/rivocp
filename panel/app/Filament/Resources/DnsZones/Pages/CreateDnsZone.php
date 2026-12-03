<?php

namespace App\Filament\Resources\DnsZones\Pages;

use App\Filament\Resources\DnsZones\DnsZoneResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDnsZone extends CreateRecord
{
    protected static string $resource = DnsZoneResource::class;
}
