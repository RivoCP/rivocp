<?php

namespace App\Filament\Resources\RemoteUsers;

use App\Support\RivoLang;

use App\Filament\Resources\RemoteUsers\Pages\CreateRemoteUser;
use App\Filament\Resources\RemoteUsers\Pages\EditRemoteUser;
use App\Filament\Resources\RemoteUsers\Pages\ListRemoteUsers;
use App\Filament\Resources\RemoteUsers\Schemas\RemoteUserForm;
use App\Filament\Resources\RemoteUsers\Tables\RemoteUsersTable;
use App\Models\RemoteUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RemoteUserResource extends Resource
{
    protected static ?string $model = RemoteUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 13;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('API-Benutzer', 'Remote API User');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('API-Benutzer', 'Remote API Users');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Remote-API-Benutzer', 'Remote API Users');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return RemoteUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RemoteUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRemoteUsers::route('/'),
            'create' => CreateRemoteUser::route('/create'),
            'edit' => EditRemoteUser::route('/{record}/edit'),
        ];
    }
}
