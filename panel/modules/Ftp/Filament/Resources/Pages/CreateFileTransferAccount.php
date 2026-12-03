<?php

namespace RivoCP\Ftp\Filament\Resources\Pages;

use App\Services\Provisioning\PasswordHasher;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Ftp\Filament\Resources\FileTransferAccountResource;

class CreateFileTransferAccount extends CreateRecord
{
    protected static string $resource = FileTransferAccountResource::class;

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
