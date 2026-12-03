<?php

namespace App\Filament\Resources\MailTransports\Pages;

use App\Filament\Resources\MailTransports\MailTransportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailTransport extends EditRecord
{
    protected static string $resource = MailTransportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
