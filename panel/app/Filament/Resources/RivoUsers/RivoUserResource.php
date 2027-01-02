<?php

namespace App\Filament\Resources\RivoUsers;

use App\Support\RivoLang;

use App\Filament\Resources\RivoUsers\Pages\CreateRivoUser;
use App\Filament\Resources\RivoUsers\Pages\EditRivoUser;
use App\Filament\Resources\RivoUsers\Pages\ListRivoUsers;
use App\Filament\Resources\RivoUsers\Schemas\RivoUserForm;
use App\Filament\Resources\RivoUsers\Tables\RivoUsersTable;
use App\Models\RivoUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RivoUserResource extends Resource
{
    protected static ?string $model = RivoUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = 12;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('CP Users', 'CP Users');
    }


    public static function getModelLabel(): string
    {
        return RivoLang::label('Panel-Benutzer', 'CP User');
    }

    public static function getPluralModelLabel(): string
    {
        return RivoLang::label('Panel-Benutzer', 'CP Users');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return RivoUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RivoUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRivoUsers::route('/'),
            'create' => CreateRivoUser::route('/create'),
            'edit' => EditRivoUser::route('/{record}/edit'),
        ];
    }
}
