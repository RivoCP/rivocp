<?php

namespace App\Filament\Resources\BackupTargets\Pages;

use App\Filament\Resources\BackupTargets\BackupTargetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBackupTarget extends EditRecord
{
    protected static string $resource = BackupTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
