<?php

namespace RivoCP\Database\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;

class ListDatabaseInstances extends ListRecords
{
    protected static string $resource = DatabaseInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
