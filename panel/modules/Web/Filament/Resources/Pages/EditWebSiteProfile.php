<?php

namespace RivoCP\Web\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\Web\Filament\Resources\WebSiteProfileResource;

class EditWebSiteProfile extends EditRecord
{
    protected static string $resource = WebSiteProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
