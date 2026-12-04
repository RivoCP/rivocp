<?php

namespace RivoCP\FileManager\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use RivoCP\FileManager\Filament\Resources\FileManagerSsoLogResource;

class ListFileManagerSsoLogs extends ListRecords
{
    protected static string $resource = FileManagerSsoLogResource::class;
}
