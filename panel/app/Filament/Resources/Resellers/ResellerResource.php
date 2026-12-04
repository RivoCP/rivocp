<?php

namespace App\Filament\Resources\Resellers;

use App\Support\RivoLang;

use App\Filament\Resources\Resellers\Pages\CreateReseller;
use App\Filament\Resources\Resellers\Pages\EditReseller;
use App\Filament\Resources\Resellers\Pages\ListResellers;
use App\Filament\Resources\Resellers\Schemas\ResellerForm;
use App\Filament\Resources\Resellers\Tables\ResellersTable;
use App\Models\Reseller;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ResellerResource extends Resource
{
    protected static ?string $model = Reseller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('clients');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Reseller}', '{Reseller}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Reseller}', '{Resellers}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Reseller}', '{Resellers}');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return ResellerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ResellersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListResellers::route('/'),
            'create' => CreateReseller::route('/create'),
            'edit' => EditReseller::route('/{record}/edit'),
        ];
    }
}
