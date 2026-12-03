<?php

namespace App\Filament\Resources\SysLogs\Pages;

use App\Filament\Resources\SysLogs\SysLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSysLogs extends ListRecords
{
    protected static string $resource = SysLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
