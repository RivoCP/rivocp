<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebDomain extends EditRecord
{
    protected static string $resource = WebDomainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
