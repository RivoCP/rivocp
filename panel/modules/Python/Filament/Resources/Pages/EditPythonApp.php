<?php

namespace RivoCP\Python\Filament\Resources\Pages;

use App\Services\DatalogService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;
use RivoCP\Python\Filament\Resources\PythonAppResource;

class EditPythonApp extends EditRecord
{
    protected static string $resource = PythonAppResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $rec = $this->record;
        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_python_apps',
                action: 'u',
                primaryField: 'id',
                primaryId: (int) $rec->id,
                oldRecord: [],
                newRecord: $rec->toArray(),
                serverId: (int) ($rec->server_id ?: 1),
            );
        }
    }
}
