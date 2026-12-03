<?php

namespace App\Filament\Resources\ShellUsers\Pages;

use App\Filament\Resources\ShellUsers\ShellUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShellUser extends CreateRecord
{
    protected static string $resource = ShellUserResource::class;
}
