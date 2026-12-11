<?php

namespace RivoCP\Python\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Python\Filament\Resources\PythonAppResource;

class ListPythonApps extends ListRecords
{
    protected static string $resource = PythonAppResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
