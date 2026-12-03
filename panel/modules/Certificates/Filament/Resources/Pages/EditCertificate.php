<?php

namespace RivoCP\Certificates\Filament\Resources\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use RivoCP\Certificates\Filament\Resources\CertificateResource;

class EditCertificate extends EditRecord
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
