<?php

namespace App\Filament\Resources\ServerOperations\Pages;

use App\Filament\Resources\ServerOperations\ServerOperationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServerOperation extends EditRecord
{
    protected static string $resource = ServerOperationResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
