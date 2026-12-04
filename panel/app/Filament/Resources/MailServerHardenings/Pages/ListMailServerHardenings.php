<?php

namespace App\Filament\Resources\MailServerHardenings\Pages;

use App\Filament\Resources\MailServerHardenings\MailServerHardeningResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailServerHardenings extends ListRecords
{
    protected static string $resource = MailServerHardeningResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
