<?php

namespace App\Filament\Resources\ServerPhps\Pages;

use App\Filament\Resources\ServerPhps\ServerPhpResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServerPhp extends EditRecord
{
    protected static string $resource = ServerPhpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
