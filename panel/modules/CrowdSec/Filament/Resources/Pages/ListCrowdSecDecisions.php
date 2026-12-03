<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecDecisionResource;

class ListCrowdSecDecisions extends ListRecords
{
    protected static string $resource = CrowdSecDecisionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add Ban / Decision')];
    }
}
