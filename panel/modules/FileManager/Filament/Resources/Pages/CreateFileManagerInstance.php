<?php

namespace RivoCP\FileManager\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\FileManager\Filament\Resources\FileManagerInstanceResource;

class CreateFileManagerInstance extends CreateRecord
{
    protected static string $resource = FileManagerInstanceResource::class;
}
