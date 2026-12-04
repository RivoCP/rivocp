<?php

namespace App\Filament\Resources\MailServerHardenings\Pages;

use App\Filament\Resources\MailServerHardenings\MailServerHardeningResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMailServerHardening extends EditRecord
{
    protected static string $resource = MailServerHardeningResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
