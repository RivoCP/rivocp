<?php

namespace App\Filament\Resources\IspconfigUsers\Pages;

use App\Filament\Resources\IspconfigUsers\IspconfigUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIspconfigUser extends EditRecord
{
    protected static string $resource = IspconfigUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
