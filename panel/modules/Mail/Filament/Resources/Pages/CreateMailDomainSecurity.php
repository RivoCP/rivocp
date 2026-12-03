<?php

namespace RivoCP\Mail\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\Mail\Filament\Resources\MailDomainSecurityResource;

class CreateMailDomainSecurity extends CreateRecord
{
    protected static string $resource = MailDomainSecurityResource::class;
}
