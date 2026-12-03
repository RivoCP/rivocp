<?php

namespace App\Filament\Resources\WebdavUsers\Pages;

use App\Filament\Resources\WebdavUsers\WebdavUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWebdavUser extends CreateRecord
{
    protected static string $resource = WebdavUserResource::class;
}
