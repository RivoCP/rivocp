<?php

namespace App\Filament\Resources\MailUsers\Pages;

use App\Filament\Resources\MailUsers\MailUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailUser extends EditRecord
{
    protected static string $resource = MailUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
