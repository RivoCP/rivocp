<?php

namespace App\Filament\Resources\WebDatabases;

use App\Support\RivoLang;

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

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('databases');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank', 'Database');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbanken', 'Databases');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('SQL-Datenbanken (MariaDB)', 'SQL Databases (MariaDB)');
    }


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
