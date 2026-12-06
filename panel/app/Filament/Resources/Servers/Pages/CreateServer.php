<?php

namespace App\Filament\Resources\Servers\Pages;

use App\Filament\Resources\Servers\ServerResource;
use App\Support\ServerConfigIni;
use Filament\Resources\Pages\CreateRecord;

class CreateServer extends CreateRecord
{
    protected static string $resource = ServerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $ini = is_array($data['ini'] ?? null) ? $data['ini'] : [];

        if (! empty($ini)) {
            $data['config'] = ServerConfigIni::merge($raw, $ini);
        }

        unset($data['ini'], $data['cf'], $data['turnstile'], $data['crowdsec']);

        return $data;
    }
}
