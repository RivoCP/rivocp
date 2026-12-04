<?php

namespace App\Filament\Resources\BackupTargets\Pages;

use App\Filament\Resources\BackupTargets\BackupTargetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBackupTargets extends ListRecords
{
    protected static string $resource = BackupTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
