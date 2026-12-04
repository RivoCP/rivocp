<?php

namespace RivoCP\PhpMyAdmin\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminInstanceResource;

class EditPhpMyAdminInstance extends EditRecord
{
    protected static string $resource = PhpMyAdminInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
