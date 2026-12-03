<?php

namespace App\Filament\Resources\MailTransports\Pages;

use App\Filament\Resources\MailTransports\MailTransportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailTransports extends ListRecords
{
    protected static string $resource = MailTransportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
