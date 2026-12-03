<?php

namespace App\Filament\Resources\MailUsers\Pages;

use App\Filament\Resources\MailUsers\MailUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMailUser extends CreateRecord
{
    protected static string $resource = MailUserResource::class;
}
