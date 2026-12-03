<?php

namespace App\Filament\Resources\Firewalls\Pages;

use App\Filament\Resources\Firewalls\FirewallResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFirewalls extends ListRecords
{
    protected static string $resource = FirewallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
