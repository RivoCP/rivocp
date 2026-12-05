<?php

namespace App\Filament\Resources\NodeApps\Pages;

use App\Filament\Resources\NodeApps\NodeAppResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNodeApps extends ListRecords
{
    protected static string $resource = NodeAppResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
