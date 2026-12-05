<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailDomain extends EditRecord
{
    protected static string $resource = MailDomainResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['dkim_key_bits']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
