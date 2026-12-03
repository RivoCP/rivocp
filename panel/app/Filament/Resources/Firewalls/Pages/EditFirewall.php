<?php

namespace App\Filament\Resources\Firewalls\Pages;

use App\Filament\Resources\Firewalls\FirewallResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFirewall extends EditRecord
{
    protected static string $resource = FirewallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
