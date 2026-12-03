<?php

namespace App\Filament\Resources\SysLogs\Pages;

use App\Filament\Resources\SysLogs\SysLogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSysLog extends EditRecord
{
    protected static string $resource = SysLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
