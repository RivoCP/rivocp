<?php

namespace RivoCP\FileManager\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\FileManager\Filament\Resources\FileManagerInstanceResource;

class ListFileManagerInstances extends ListRecords
{
    protected static string $resource = FileManagerInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
