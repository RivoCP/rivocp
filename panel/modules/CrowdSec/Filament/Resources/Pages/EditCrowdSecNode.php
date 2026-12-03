<?php

namespace RivoCP\CrowdSec\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Crypt;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecNodeResource;

class EditCrowdSecNode extends EditRecord
{
    protected static string $resource = CrowdSecNodeResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $plain = (string) ($data['plain_api_key'] ?? '');
        unset($data['plain_api_key']);
        if ($plain !== '') {
            $data['bouncer_api_key_enc'] = Crypt::encryptString($plain);
        }

        return $data;
    }
}
