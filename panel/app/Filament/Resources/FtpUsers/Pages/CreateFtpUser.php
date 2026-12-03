<?php

namespace App\Filament\Resources\FtpUsers\Pages;

use App\Filament\Resources\FtpUsers\FtpUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFtpUser extends CreateRecord
{
    protected static string $resource = FtpUserResource::class;
}
