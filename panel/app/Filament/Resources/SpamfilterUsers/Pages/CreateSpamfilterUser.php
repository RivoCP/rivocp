<?php

namespace App\Filament\Resources\SpamfilterUsers\Pages;

use App\Filament\Resources\SpamfilterUsers\SpamfilterUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSpamfilterUser extends CreateRecord
{
    protected static string $resource = SpamfilterUserResource::class;
}
