<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Dns\Filament\Resources\DnsZoneBindingResource;

class ListDnsZoneBindings extends ListRecords
{
    protected static string $resource = DnsZoneBindingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
