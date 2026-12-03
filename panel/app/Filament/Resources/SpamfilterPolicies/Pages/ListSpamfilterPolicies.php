<?php

namespace App\Filament\Resources\SpamfilterPolicies\Pages;

use App\Filament\Resources\SpamfilterPolicies\SpamfilterPolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpamfilterPolicies extends ListRecords
{
    protected static string $resource = SpamfilterPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
