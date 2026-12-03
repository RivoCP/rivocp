<?php

namespace RivoCP\Database\Filament\Resources\Pages;

use App\Services\Provisioning\PasswordHasher;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;

class CreateDatabaseInstance extends CreateRecord
{
    protected static string $resource = DatabaseInstanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $plain = (string) ($data['plain_password'] ?? '');
        unset($data['plain_password']);
        if ($plain !== '') {
            $data['password_hash'] = PasswordHasher::cryptSha512($plain);
        }

        return $data;
    }
}
