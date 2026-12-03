<?php

namespace App\Filament\Resources\WebFolders\Pages;

use App\Filament\Resources\WebFolders\WebFolderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebFolders extends ListRecords
{
    protected static string $resource = WebFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
