<?php

namespace RivoCP\Mail\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\Mail\Filament\Resources\MailDomainSecurityResource;

class EditMailDomainSecurity extends EditRecord
{
    protected static string $resource = MailDomainSecurityResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
