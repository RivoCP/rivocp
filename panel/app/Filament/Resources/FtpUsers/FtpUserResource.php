<?php

namespace App\Filament\Resources\FtpUsers;

use App\Support\RivoLang;

use App\Filament\Resources\FtpUsers\Pages\CreateFtpUser;
use App\Filament\Resources\FtpUsers\Pages\EditFtpUser;
use App\Filament\Resources\FtpUsers\Pages\ListFtpUsers;
use App\Filament\Resources\FtpUsers\Schemas\FtpUserForm;
use App\Filament\Resources\FtpUsers\Tables\FtpUsersTable;
use App\Models\FtpUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FtpUserResource extends Resource
{
    protected static ?string $model = FtpUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('FTP-Benutzer', 'FTP Account');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('FTP-Benutzer', 'FTP Accounts');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('FTP-Benutzer', 'FTP Accounts');
    }


    public static function form(Schema $schema): Schema
    {
        return FtpUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FtpUsersTable::configure($table);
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
            'index' => ListFtpUsers::route('/'),
            'create' => CreateFtpUser::route('/create'),
            'edit' => EditFtpUser::route('/{record}/edit'),
        ];
    }
}
