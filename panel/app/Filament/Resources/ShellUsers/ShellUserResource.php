<?php

namespace App\Filament\Resources\ShellUsers;

use App\Support\RivoLang;

use App\Filament\Resources\ShellUsers\Pages\CreateShellUser;
use App\Filament\Resources\ShellUsers\Pages\EditShellUser;
use App\Filament\Resources\ShellUsers\Pages\ListShellUsers;
use App\Filament\Resources\ShellUsers\Schemas\ShellUserForm;
use App\Filament\Resources\ShellUsers\Tables\ShellUsersTable;
use App\Models\ShellUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShellUserResource extends Resource
{
    protected static ?string $model = ShellUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Shell-Benutzer}', '{Shell User}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Shell-Benutzer}', '{Shell Users}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Shell-Benutzer}', '{Shell Users}');
    }


    public static function form(Schema $schema): Schema
    {
        return ShellUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShellUsersTable::configure($table);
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
            'index' => ListShellUsers::route('/'),
            'create' => CreateShellUser::route('/create'),
            'edit' => EditShellUser::route('/{record}/edit'),
        ];
    }
}
