<?php

namespace App\Filament\Resources\DockerStacks\Pages;

use App\Filament\Resources\DockerStacks\DockerStackResource;
use App\Models\DockerStack;
use Filament\Resources\Pages\CreateRecord;

class CreateDockerStack extends CreateRecord
{
    protected static string $resource = DockerStackResource::class;

    protected function afterCreate(): void
    {
        $plainEnv = (string) ($this->form->getRawState()['env_vars_plain'] ?? '');
        if ($plainEnv !== '' && $this->record instanceof DockerStack) {
            $this->record->setPlainEnvVars($plainEnv);
            $this->record->save();
        }
    }
}
