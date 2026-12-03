<?php

namespace App\Filament\Resources\DnsSlaves\Pages;

use App\Filament\Resources\DnsSlaves\DnsSlaveResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDnsSlaves extends ListRecords
{
    protected static string $resource = DnsSlaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
