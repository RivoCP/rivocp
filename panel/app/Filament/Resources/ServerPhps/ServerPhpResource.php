<?php

namespace App\Filament\Resources\ServerPhps;

use App\Support\RivoLang;

use App\Filament\Resources\ServerPhps\Pages\CreateServerPhp;
use App\Filament\Resources\ServerPhps\Pages\EditServerPhp;
use App\Filament\Resources\ServerPhps\Pages\ListServerPhps;
use App\Filament\Resources\ServerPhps\Schemas\ServerPhpForm;
use App\Filament\Resources\ServerPhps\Tables\ServerPhpsTable;
use App\Models\ServerPhp;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ServerPhpResource extends Resource
{
    protected static ?string $model = ServerPhp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{PHP-Version}', '{PHP Version}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{PHP-Versionen}', '{PHP Versions}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{PHP-Versionen}', '{PHP Versions}');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return ServerPhpForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServerPhpsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServerPhps::route('/'),
            'create' => CreateServerPhp::route('/create'),
            'edit' => EditServerPhp::route('/{record}/edit'),
        ];
    }
}
