<?php

namespace App\Filament\Resources\MailAllowedSenders\Pages;

use App\Filament\Resources\MailAllowedSenders\MailAllowedSenderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMailAllowedSenders extends ListRecords
{
    protected static string $resource = MailAllowedSenderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
