<?php

namespace App\Filament\Resources\SpamfilterWblists\Pages;

use App\Filament\Resources\SpamfilterWblists\SpamfilterWblistResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpamfilterWblist extends EditRecord
{
    protected static string $resource = SpamfilterWblistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
