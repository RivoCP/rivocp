<?php

namespace App\Filament\Resources\ServerIps\Pages;

use App\Filament\Resources\ServerIps\ServerIpResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServerIp extends EditRecord
{
    protected static string $resource = ServerIpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
