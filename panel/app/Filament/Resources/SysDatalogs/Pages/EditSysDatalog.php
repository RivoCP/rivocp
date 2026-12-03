<?php

namespace App\Filament\Resources\SysDatalogs\Pages;

use App\Filament\Resources\SysDatalogs\SysDatalogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSysDatalog extends EditRecord
{
    protected static string $resource = SysDatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
