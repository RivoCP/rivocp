<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\Dns\Filament\Resources\DnsZoneBindingResource;

class CreateDnsZoneBinding extends CreateRecord
{
    protected static string $resource = DnsZoneBindingResource::class;
}
