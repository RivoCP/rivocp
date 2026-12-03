<?php

namespace App\Filament\Resources\WebDatabaseUsers\Pages;

use App\Filament\Resources\WebDatabaseUsers\WebDatabaseUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebDatabaseUsers extends ListRecords
{
    protected static string $resource = WebDatabaseUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
