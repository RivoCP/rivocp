<?php

namespace RivoCP\Mail\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RivoCP\Mail\Filament\Resources\MailAppPasswordResource;

class ListMailAppPasswords extends ListRecords
{
    protected static string $resource = MailAppPasswordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
