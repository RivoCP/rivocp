<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use App\Support\CustomerNumberGenerator;
use Filament\Resources\Pages\CreateRecord;

class CreateClient extends CreateRecord
{
    protected static string $resource = ClientResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (trim((string) ($data['customer_no'] ?? '')) === '') {
            $data['customer_no'] = CustomerNumberGenerator::nextAndIncrement();
        }

        return $data;
    }
}
