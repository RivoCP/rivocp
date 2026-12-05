<?php

namespace App\Filament\Resources\NodeApps\Pages;

use App\Filament\Resources\NodeApps\NodeAppResource;
use App\Models\NodeApp;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNodeApp extends EditRecord
{
    protected static string $resource = NodeAppResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $plainEnv = (string) ($this->form->getRawState()['env_vars_plain'] ?? '');
        if ($plainEnv !== '' && $this->record instanceof NodeApp) {
            $this->record->setPlainEnvVars($plainEnv);
            $this->record->save();
        }
    }
}
