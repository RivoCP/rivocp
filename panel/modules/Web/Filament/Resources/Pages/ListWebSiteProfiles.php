<?php

namespace RivoCP\Web\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Web\Filament\Resources\WebSiteProfileResource;

class ListWebSiteProfiles extends ListRecords
{
    protected static string $resource = WebSiteProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
