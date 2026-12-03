<?php

namespace App\Filament\Resources\WebdavUsers\Pages;

use App\Filament\Resources\WebdavUsers\WebdavUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebdavUser extends EditRecord
{
    protected static string $resource = WebdavUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
