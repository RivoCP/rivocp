<?php

namespace App\Filament\Resources\WebDatabases;

use App\Filament\Resources\WebDatabases\Pages\CreateWebDatabase;
use App\Filament\Resources\WebDatabases\Pages\EditWebDatabase;
use App\Filament\Resources\WebDatabases\Pages\ListWebDatabases;
use App\Filament\Resources\WebDatabases\Schemas\WebDatabaseForm;
use App\Filament\Resources\WebDatabases\Tables\WebDatabasesTable;
use App\Models\WebDatabase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WebDatabaseResource extends Resource
{
    protected static ?string $model = WebDatabase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Sites';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Databases';

    public static function form(Schema $schema): Schema
    {
        return WebDatabaseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebDatabasesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebDatabases::route('/'),
            'create' => CreateWebDatabase::route('/create'),
            'edit' => EditWebDatabase::route('/{record}/edit'),
        ];
    }
}
