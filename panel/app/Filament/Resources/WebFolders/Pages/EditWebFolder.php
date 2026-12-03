<?php

namespace App\Filament\Resources\WebFolders\Pages;

use App\Filament\Resources\WebFolders\WebFolderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebFolder extends EditRecord
{
    protected static string $resource = WebFolderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
