<?php

namespace App\Filament\Resources\WebDatabases\Pages;

use App\Filament\Resources\WebDatabases\WebDatabaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebDatabase extends EditRecord
{
    protected static string $resource = WebDatabaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
