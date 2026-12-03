<?php

namespace RivoCP\Certificates\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use RivoCP\Certificates\Filament\Resources\CertificateResource;

class CreateCertificate extends CreateRecord
{
    protected static string $resource = CertificateResource::class;
}
