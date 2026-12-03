<?php

namespace RivoCP\Database\Filament\Resources\Pages;

use App\Services\Provisioning\PasswordHasher;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;

class EditDatabaseInstance extends EditRecord
{
    protected static string $resource = DatabaseInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $plain = (string) ($data['plain_password'] ?? '');
        unset($data['plain_password']);
        if ($plain !== '') {
            $data['password_hash'] = PasswordHasher::cryptSha512($plain);
        }

        return $data;
    }
}
