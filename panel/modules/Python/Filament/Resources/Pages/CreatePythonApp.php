<?php

namespace RivoCP\Python\Filament\Resources\Pages;

use App\Services\DatalogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;
use RivoCP\Python\Filament\Resources\PythonAppResource;

class CreatePythonApp extends CreateRecord
{
    protected static string $resource = PythonAppResource::class;

    protected function afterCreate(): void
    {
        $rec = $this->record;
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_python_apps',
                action: 'i',
                primaryField: 'id',
                primaryId: (int) $rec->id,
                oldRecord: [],
                newRecord: $rec->toArray(),
                serverId: (int) ($rec->server_id ?: 1),
            );
        }
    }
}
