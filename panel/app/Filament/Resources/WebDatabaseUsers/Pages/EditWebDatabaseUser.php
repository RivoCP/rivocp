<?php

namespace App\Filament\Resources\WebDatabaseUsers\Pages;

use App\Filament\Resources\WebDatabaseUsers\WebDatabaseUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebDatabaseUser extends EditRecord
{
    protected static string $resource = WebDatabaseUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
