<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecDecisionResource;

class CreateCrowdSecDecision extends CreateRecord
{
    protected static string $resource = CrowdSecDecisionResource::class;
}
