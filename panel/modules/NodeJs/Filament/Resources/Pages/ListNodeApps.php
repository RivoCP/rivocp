<?php

namespace RivoCP\NodeJs\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\NodeJs\Filament\Resources\NodeAppResource;

class ListNodeApps extends ListRecords
{
    protected static string $resource = NodeAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
