<?php

namespace App\Filament\Resources\SpamfilterUsers\Pages;

use App\Filament\Resources\SpamfilterUsers\SpamfilterUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpamfilterUser extends EditRecord
{
    protected static string $resource = SpamfilterUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
