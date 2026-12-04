<?php

namespace App\Filament\Resources\MailAllowedSenders\Pages;

use App\Filament\Resources\MailAllowedSenders\MailAllowedSenderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailAllowedSender extends EditRecord
{
    protected static string $resource = MailAllowedSenderResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
