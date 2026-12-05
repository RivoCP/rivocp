<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Models\MailDomain;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class CreateMailDomain extends CreateRecord
{
    protected static string $resource = MailDomainResource::class;

    protected function afterCreate(): void
    {
        /** @var MailDomain $record */
        $record = $this->record;

        if ($record->dkim === 'y' && trim((string) $record->dkim_public) === '') {
            app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($record);
        }
    }
}
