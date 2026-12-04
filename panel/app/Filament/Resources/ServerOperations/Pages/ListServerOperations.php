<?php

namespace App\Filament\Resources\ServerOperations\Pages;

use App\Filament\Resources\ServerOperations\ServerOperationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServerOperations extends ListRecords
{
    protected static string $resource = ServerOperationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
