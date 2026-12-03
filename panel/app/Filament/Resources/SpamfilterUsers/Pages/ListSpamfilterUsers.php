<?php

namespace App\Filament\Resources\SpamfilterUsers\Pages;

use App\Filament\Resources\SpamfilterUsers\SpamfilterUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpamfilterUsers extends ListRecords
{
    protected static string $resource = SpamfilterUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
