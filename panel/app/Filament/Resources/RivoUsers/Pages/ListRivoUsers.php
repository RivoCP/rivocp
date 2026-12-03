<?php

namespace App\Filament\Resources\RivoUsers\Pages;

use App\Filament\Resources\RivoUsers\RivoUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRivoUsers extends ListRecords
{
    protected static string $resource = RivoUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
