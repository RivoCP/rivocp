<?php

namespace App\Filament\Resources\DnsSlaves\Pages;

use App\Filament\Resources\DnsSlaves\DnsSlaveResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDnsSlave extends CreateRecord
{
    protected static string $resource = DnsSlaveResource::class;
}
