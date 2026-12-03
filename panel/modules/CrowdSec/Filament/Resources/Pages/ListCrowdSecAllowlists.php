<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecAllowlistResource;

class ListCrowdSecAllowlists extends ListRecords
{
    protected static string $resource = CrowdSecAllowlistResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
