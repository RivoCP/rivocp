<?php

namespace App\Filament\Resources\ClientTemplates\Pages;

use App\Filament\Resources\ClientTemplates\ClientTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientTemplate extends EditRecord
{
    protected static string $resource = ClientTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
