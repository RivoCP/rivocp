<?php

namespace App\Filament\Resources\SpamfilterPolicies\Pages;

use App\Filament\Resources\SpamfilterPolicies\SpamfilterPolicyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpamfilterPolicy extends EditRecord
{
    protected static string $resource = SpamfilterPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
