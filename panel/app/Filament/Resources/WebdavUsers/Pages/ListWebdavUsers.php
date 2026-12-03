<?php

namespace App\Filament\Resources\WebdavUsers\Pages;

use App\Filament\Resources\WebdavUsers\WebdavUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebdavUsers extends ListRecords
{
    protected static string $resource = WebdavUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
