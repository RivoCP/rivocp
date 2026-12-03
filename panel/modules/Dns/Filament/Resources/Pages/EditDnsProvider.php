<?php

namespace RivoCP\Dns\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Crypt;
use RivoCP\Dns\Filament\Resources\DnsProviderResource;

class EditDnsProvider extends EditRecord
{
    protected static string $resource = DnsProviderResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $plain = (string) ($data['plain_api_token'] ?? '');
        unset($data['plain_api_token']);

        if ($plain !== '') {
            $data['api_token_enc'] = Crypt::encryptString($plain);
        }

        return $data;
    }
}
