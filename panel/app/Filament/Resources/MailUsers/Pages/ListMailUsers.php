<?php

namespace App\Filament\Resources\MailUsers\Pages;

use App\Filament\Resources\MailUsers\MailUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailUsers extends ListRecords
{
    protected static string $resource = MailUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
