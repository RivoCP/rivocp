<?php

namespace App\Filament\Resources\RemoteUsers\Pages;

use App\Filament\Resources\RemoteUsers\RemoteUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRemoteUser extends EditRecord
{
    protected static string $resource = RemoteUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
