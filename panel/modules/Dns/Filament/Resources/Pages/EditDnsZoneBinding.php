<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\Dns\Filament\Resources\DnsZoneBindingResource;

class EditDnsZoneBinding extends EditRecord
{
    protected static string $resource = DnsZoneBindingResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
