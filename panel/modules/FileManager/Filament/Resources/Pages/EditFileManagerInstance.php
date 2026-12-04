<?php

namespace RivoCP\FileManager\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\FileManager\Filament\Resources\FileManagerInstanceResource;

class EditFileManagerInstance extends EditRecord
{
    protected static string $resource = FileManagerInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
