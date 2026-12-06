<?php

namespace App\Filament\Resources\WebFolders;

use App\Support\RivoLang;

use App\Filament\Resources\WebFolders\Pages\CreateWebFolder;
use App\Filament\Resources\WebFolders\Pages\EditWebFolder;
use App\Filament\Resources\WebFolders\Pages\ListWebFolders;
use App\Filament\Resources\WebFolders\Schemas\WebFolderForm;
use App\Filament\Resources\WebFolders\Tables\WebFoldersTable;
use App\Models\WebFolder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WebFolderResource extends Resource
{
    protected static ?string $model = WebFolder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 9;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Geschütztes Verzeichnis', 'Protected Folder');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Geschützte Verzeichnisse', 'Protected Folders');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Geschützte Verzeichnisse', 'Protected Folders');
    }


    public static function form(Schema $schema): Schema
    {
        return WebFolderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebFoldersTable::configure($table);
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
            'index' => ListWebFolders::route('/'),
            'create' => CreateWebFolder::route('/create'),
            'edit' => EditWebFolder::route('/{record}/edit'),
        ];
    }
}
