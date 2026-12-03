<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecAllowlistResource;

class EditCrowdSecAllowlist extends EditRecord
{
    protected static string $resource = CrowdSecAllowlistResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
