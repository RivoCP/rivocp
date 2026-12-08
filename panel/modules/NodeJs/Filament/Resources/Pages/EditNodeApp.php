<?php

namespace RivoCP\NodeJs\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\NodeJs\Filament\Resources\NodeAppResource;

class EditNodeApp extends EditRecord
{
    protected static string $resource = NodeAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
