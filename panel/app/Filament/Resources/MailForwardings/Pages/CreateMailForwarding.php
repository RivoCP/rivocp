<?php

namespace App\Filament\Resources\MailForwardings\Pages;

use App\Filament\Resources\MailForwardings\MailForwardingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMailForwarding extends CreateRecord
{
    protected static string $resource = MailForwardingResource::class;
}
