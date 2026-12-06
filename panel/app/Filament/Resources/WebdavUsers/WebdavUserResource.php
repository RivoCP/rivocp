<?php

namespace App\Filament\Resources\WebdavUsers;

use App\Support\RivoLang;

use App\Filament\Resources\WebdavUsers\Pages\CreateWebdavUser;
use App\Filament\Resources\WebdavUsers\Pages\EditWebdavUser;
use App\Filament\Resources\WebdavUsers\Pages\ListWebdavUsers;
use App\Filament\Resources\WebdavUsers\Schemas\WebdavUserForm;
use App\Filament\Resources\WebdavUsers\Tables\WebdavUsersTable;
use App\Models\WebdavUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WebdavUserResource extends Resource
{
    protected static ?string $model = WebdavUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('WebDAV-Benutzer', 'WebDAV User');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('WebDAV-Benutzer', 'WebDAV Users');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('WebDAV-Benutzer', 'WebDAV Users');
    }


    public static function form(Schema $schema): Schema
    {
        return WebdavUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebdavUsersTable::configure($table);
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
            'index' => ListWebdavUsers::route('/'),
            'create' => CreateWebdavUser::route('/create'),
            'edit' => EditWebdavUser::route('/{record}/edit'),
        ];
    }
}
