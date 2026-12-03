<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecAllowlistResource;

class CreateCrowdSecAllowlist extends CreateRecord
{
    protected static string $resource = CrowdSecAllowlistResource::class;
}
