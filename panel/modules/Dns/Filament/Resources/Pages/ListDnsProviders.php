<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Dns\Filament\Resources\DnsProviderResource;

class ListDnsProviders extends ListRecords
{
    protected static string $resource = DnsProviderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
