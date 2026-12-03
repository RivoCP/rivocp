<?php

namespace App\Filament\Resources\MailForwardings\Pages;

use App\Filament\Resources\MailForwardings\MailForwardingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailForwarding extends EditRecord
{
    protected static string $resource = MailForwardingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
