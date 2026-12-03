<?php

namespace App\Filament\Resources\ServerIps\Pages;

use App\Filament\Resources\ServerIps\ServerIpResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServerIps extends ListRecords
{
    protected static string $resource = ServerIpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
