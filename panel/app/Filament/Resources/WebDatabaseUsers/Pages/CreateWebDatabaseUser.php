<?php

namespace App\Filament\Resources\WebDatabaseUsers\Pages;

use App\Filament\Resources\WebDatabaseUsers\WebDatabaseUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWebDatabaseUser extends CreateRecord
{
    protected static string $resource = WebDatabaseUserResource::class;
}
