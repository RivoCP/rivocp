<?php

namespace App\Filament\Resources\RemoteUsers\Pages;

use App\Filament\Resources\RemoteUsers\RemoteUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRemoteUsers extends ListRecords
{
    protected static string $resource = RemoteUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
