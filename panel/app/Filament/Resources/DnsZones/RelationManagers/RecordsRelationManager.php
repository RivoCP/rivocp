<?php

namespace App\Filament\Resources\DnsZones\RelationManagers;

use App\Filament\Resources\DnsRecords\Schemas\DnsRecordForm;
use App\Filament\Resources\DnsRecords\Tables\DnsRecordsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'records';

    protected static ?string $title = 'DNS Records';

    public function form(Schema $schema): Schema
    {
        return DnsRecordForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return DnsRecordsTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
