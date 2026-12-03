<?php

namespace App\Filament\Resources\MailForwardings\Pages;

use App\Filament\Resources\MailForwardings\MailForwardingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailForwardings extends ListRecords
{
    protected static string $resource = MailForwardingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
