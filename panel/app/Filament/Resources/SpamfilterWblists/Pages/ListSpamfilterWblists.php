<?php

namespace App\Filament\Resources\SpamfilterWblists\Pages;

use App\Filament\Resources\SpamfilterWblists\SpamfilterWblistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpamfilterWblists extends ListRecords
{
    protected static string $resource = SpamfilterWblistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
