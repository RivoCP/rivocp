<?php

namespace App\Filament\Resources\WebDatabaseUsers;

use App\Support\RivoLang;

use App\Filament\Resources\WebDatabaseUsers\Pages\CreateWebDatabaseUser;
use App\Filament\Resources\WebDatabaseUsers\Pages\EditWebDatabaseUser;
use App\Filament\Resources\WebDatabaseUsers\Pages\ListWebDatabaseUsers;
use App\Filament\Resources\WebDatabaseUsers\Schemas\WebDatabaseUserForm;
use App\Filament\Resources\WebDatabaseUsers\Tables\WebDatabaseUsersTable;
use App\Models\WebDatabaseUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WebDatabaseUserResource extends Resource
{
    protected static ?string $model = WebDatabaseUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('databases');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank-Benutzer', 'Database User');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank-Benutzer', 'Database Users');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank-Benutzer', 'Database Users');
    }


    public static function form(Schema $schema): Schema
    {
        return WebDatabaseUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebDatabaseUsersTable::configure($table);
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
            'index' => ListWebDatabaseUsers::route('/'),
            'create' => CreateWebDatabaseUser::route('/create'),
            'edit' => EditWebDatabaseUser::route('/{record}/edit'),
        ];
    }
}
