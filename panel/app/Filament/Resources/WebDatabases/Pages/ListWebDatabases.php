<?php

namespace App\Filament\Resources\WebDatabases\Pages;

use App\Filament\Resources\WebDatabases\WebDatabaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebDatabases extends ListRecords
{
    protected static string $resource = WebDatabaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
