<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Models\MailDomain;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class CreateMailDomain extends CreateRecord
{
    protected static string $resource = MailDomainResource::class;

    protected int $dkimKeyBits = 2048;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->dkimKeyBits = (int) ($data['dkim_key_bits'] ?? 2048);
        unset(
            $data['dkim_key_bits'],
            $data['sec_arc_enabled'],
            $data['sec_dane_enabled'],
            $data['sec_mta_sts_mode'],
            $data['sec_dmarc_policy'],
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var MailDomain $record */
        $record = $this->record;

        if ($record->dkim === 'y' && trim((string) $record->dkim_public) === '') {
            app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($record, $this->dkimKeyBits);
        }
    }
}
