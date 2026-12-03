<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMailDomain extends CreateRecord
{
    protected static string $resource = MailDomainResource::class;
}
