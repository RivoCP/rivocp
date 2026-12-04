<?php

namespace RivoCP\PhpMyAdmin\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminSsoLogResource;

class ListPhpMyAdminSsoLogs extends ListRecords
{
    protected static string $resource = PhpMyAdminSsoLogResource::class;
}
