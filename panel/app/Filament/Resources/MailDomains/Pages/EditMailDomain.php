<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailDomain extends EditRecord
{
    protected static string $resource = MailDomainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
