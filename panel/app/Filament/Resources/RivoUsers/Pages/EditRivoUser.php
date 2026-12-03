<?php

namespace App\Filament\Resources\RivoUsers\Pages;

use App\Filament\Resources\RivoUsers\RivoUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRivoUser extends EditRecord
{
    protected static string $resource = RivoUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
