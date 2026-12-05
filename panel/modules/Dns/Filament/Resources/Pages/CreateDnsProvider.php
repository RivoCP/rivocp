<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Crypt;
use RivoCP\Dns\Filament\Resources\DnsProviderResource;

class CreateDnsProvider extends CreateRecord
{
    protected static string $resource = DnsProviderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $plain = (string) ($data['plain_api_token'] ?? '');
        unset($data['plain_api_token']);

        if ($plain !== '') {
            $data['api_token_enc'] = Crypt::encryptString($plain);
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
