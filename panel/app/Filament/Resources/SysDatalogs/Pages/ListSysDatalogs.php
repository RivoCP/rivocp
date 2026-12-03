<?php

namespace App\Filament\Resources\SysDatalogs\Pages;

use App\Filament\Resources\SysDatalogs\SysDatalogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSysDatalogs extends ListRecords
{
    protected static string $resource = SysDatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
