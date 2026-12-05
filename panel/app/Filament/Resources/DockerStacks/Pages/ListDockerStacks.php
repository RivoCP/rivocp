<?php

namespace App\Filament\Resources\DockerStacks\Pages;

use App\Filament\Resources\DockerStacks\DockerStackResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDockerStacks extends ListRecords
{
    protected static string $resource = DockerStackResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
