<?php

namespace RivoCP\Mail\Filament\Resources\Pages;

use App\Services\Provisioning\PasswordHasher;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use RivoCP\Mail\Filament\Resources\MailAppPasswordResource;

class CreateMailAppPassword extends CreateRecord
{
    protected static string $resource = MailAppPasswordResource::class;

    private string $generatedPlain = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->generatedPlain = implode('-', str_split(bin2hex(random_bytes(10)), 4));
        $data['password_hash'] = PasswordHasher::cryptSha512($this->generatedPlain);

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->title('App Password created (shown once!)')
            ->body("Copy this password now: {$this->generatedPlain}")
            ->persistent()
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
