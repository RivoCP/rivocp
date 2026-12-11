<?php

namespace App\Filament\Resources\WebDomains\RelationManagers;

use App\Filament\Resources\WebDatabases\Schemas\WebDatabaseForm;
use App\Filament\Resources\WebDatabases\Tables\WebDatabasesTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class DatabasesRelationManager extends RelationManager
{
    protected static string $relationship = 'databases';

    protected static ?string $title = 'Datenbanken';

    public function form(Schema $schema): Schema
    {
        return WebDatabaseForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return WebDatabasesTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
