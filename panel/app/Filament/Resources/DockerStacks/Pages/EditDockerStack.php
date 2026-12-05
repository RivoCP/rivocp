<?php

namespace App\Filament\Resources\DockerStacks\Pages;

use App\Filament\Resources\DockerStacks\DockerStackResource;
use App\Models\DockerStack;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDockerStack extends EditRecord
{
    protected static string $resource = DockerStackResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $plainEnv = (string) ($this->form->getRawState()['env_vars_plain'] ?? '');
        if ($plainEnv !== '' && $this->record instanceof DockerStack) {
            $this->record->setPlainEnvVars($plainEnv);
            $this->record->save();
        }
    }
}
