<?php

namespace App\Filament\Resources\ClientTemplates\Pages;

use App\Filament\Resources\ClientTemplates\ClientTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClientTemplates extends ListRecords
{
    protected static string $resource = ClientTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
