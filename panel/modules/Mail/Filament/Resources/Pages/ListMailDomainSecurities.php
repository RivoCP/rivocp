<?php

namespace RivoCP\Mail\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Mail\Filament\Resources\MailDomainSecurityResource;

class ListMailDomainSecurities extends ListRecords
{
    protected static string $resource = MailDomainSecurityResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
