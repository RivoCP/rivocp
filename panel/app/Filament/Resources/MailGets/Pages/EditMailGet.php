<?php

namespace App\Filament\Resources\MailGets\Pages;

use App\Filament\Resources\MailGets\MailGetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailGet extends EditRecord
{
    protected static string $resource = MailGetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
