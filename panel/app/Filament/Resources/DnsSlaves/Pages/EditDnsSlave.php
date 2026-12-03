<?php

namespace App\Filament\Resources\DnsSlaves\Pages;

use App\Filament\Resources\DnsSlaves\DnsSlaveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDnsSlave extends EditRecord
{
    protected static string $resource = DnsSlaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
