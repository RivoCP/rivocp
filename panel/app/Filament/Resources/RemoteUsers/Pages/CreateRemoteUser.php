<?php

namespace App\Filament\Resources\RemoteUsers\Pages;

use App\Filament\Resources\RemoteUsers\RemoteUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRemoteUser extends CreateRecord
{
    protected static string $resource = RemoteUserResource::class;
}
