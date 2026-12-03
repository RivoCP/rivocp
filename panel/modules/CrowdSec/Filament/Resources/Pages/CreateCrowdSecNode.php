<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Crypt;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecNodeResource;

class CreateCrowdSecNode extends CreateRecord
{
    protected static string $resource = CrowdSecNodeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $plain = (string) ($data['plain_api_key'] ?? '');
        unset($data['plain_api_key']);
        if ($plain !== '') {
            $data['bouncer_api_key_enc'] = Crypt::encryptString($plain);
        }

        return $data;
    }
}
