<?php

namespace App\Filament\Resources\SpamfilterWblists;

use App\Support\RivoLang;

use App\Filament\Resources\SpamfilterWblists\Pages\CreateSpamfilterWblist;
use App\Filament\Resources\SpamfilterWblists\Pages\EditSpamfilterWblist;
use App\Filament\Resources\SpamfilterWblists\Pages\ListSpamfilterWblists;
use App\Filament\Resources\SpamfilterWblists\Schemas\SpamfilterWblistForm;
use App\Filament\Resources\SpamfilterWblists\Tables\SpamfilterWblistsTable;
use App\Models\SpamfilterWblist;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SpamfilterWblistResource extends Resource
{
    protected static ?string $model = SpamfilterWblist::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 10;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Whitelist/Blacklist-Eintrag', 'Whitelist / Blacklist Entry');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Whitelist / Blacklist', 'Whitelist / Blacklist');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Whitelist / Blacklist', 'Whitelist / Blacklist');
    }


    public static function form(Schema $schema): Schema
    {
        return SpamfilterWblistForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpamfilterWblistsTable::configure($table);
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
            'index' => ListSpamfilterWblists::route('/'),
            'create' => CreateSpamfilterWblist::route('/create'),
            'edit' => EditSpamfilterWblist::route('/{record}/edit'),
        ];
    }
}
