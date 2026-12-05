<?php

namespace App\Filament\Resources\NodeApps\Pages;

use App\Filament\Resources\NodeApps\NodeAppResource;
use App\Models\NodeApp;
use Filament\Resources\Pages\CreateRecord;

class CreateNodeApp extends CreateRecord
{
    protected static string $resource = NodeAppResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['app_root']) && ! empty($data['app_name'])) {
            $data['app_root'] = '/var/www/node-apps/' . $data['app_name'];
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $plainEnv = (string) ($this->form->getRawState()['env_vars_plain'] ?? '');
        if ($plainEnv !== '' && $this->record instanceof NodeApp) {
            $this->record->setPlainEnvVars($plainEnv);
            $this->record->save();
        }
    }
}
