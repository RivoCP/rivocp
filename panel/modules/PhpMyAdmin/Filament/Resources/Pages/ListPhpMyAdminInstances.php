<?php

namespace RivoCP\PhpMyAdmin\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminInstanceResource;

class ListPhpMyAdminInstances extends ListRecords
{
    protected static string $resource = PhpMyAdminInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
