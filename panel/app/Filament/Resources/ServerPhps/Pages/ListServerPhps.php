<?php

namespace App\Filament\Resources\ServerPhps\Pages;

use App\Filament\Resources\ServerPhps\ServerPhpResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServerPhps extends ListRecords
{
    protected static string $resource = ServerPhpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
