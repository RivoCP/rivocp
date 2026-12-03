<?php

namespace App\Filament\Resources\IspconfigUsers\Pages;

use App\Filament\Resources\IspconfigUsers\IspconfigUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIspconfigUsers extends ListRecords
{
    protected static string $resource = IspconfigUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
