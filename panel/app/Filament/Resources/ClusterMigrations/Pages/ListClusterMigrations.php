<?php

namespace App\Filament\Resources\ClusterMigrations\Pages;

use App\Filament\Resources\ClusterMigrations\ClusterMigrationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClusterMigrations extends ListRecords
{
    protected static string $resource = ClusterMigrationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
