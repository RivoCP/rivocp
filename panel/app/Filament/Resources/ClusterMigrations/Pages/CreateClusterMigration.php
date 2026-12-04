<?php

namespace App\Filament\Resources\ClusterMigrations\Pages;

use App\Filament\Resources\ClusterMigrations\ClusterMigrationResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateClusterMigration extends CreateRecord
{
    protected static string $resource = ClusterMigrationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = 'queued';
        $data['progress_percent'] = 0;
        $data['requested_by'] = (int) (auth()->id() ?: 1);

        return $data;
    }

    protected function afterCreate(): void
    {
        DB::table('sys_remoteaction')->insert([
            'server_id' => $this->record->target_server_id,
            'tstamp' => time(),
            'action_type' => 'rivo_cluster_migrate',
            'action_param' => json_encode([
                'migration_id' => $this->record->id,
                'resource_type' => $this->record->resource_type,
                'resource_id' => $this->record->resource_id,
                'source_server_id' => $this->record->source_server_id,
            ], JSON_UNESCAPED_SLASHES),
            'action_state' => 'pending',
            'response' => '',
        ]);
    }
}
