<?php

namespace App\Filament\Resources\MailGets\Pages;

use App\Filament\Resources\MailGets\MailGetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailGets extends ListRecords
{
    protected static string $resource = MailGetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
