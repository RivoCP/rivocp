<?php

namespace App\Filament\Resources\ShellUsers\Pages;

use App\Filament\Resources\ShellUsers\ShellUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShellUsers extends ListRecords
{
    protected static string $resource = ShellUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
