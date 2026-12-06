<?php

namespace App\Filament\Resources\SpamfilterUsers;

use App\Support\RivoLang;

use App\Filament\Resources\SpamfilterUsers\Pages\CreateSpamfilterUser;
use App\Filament\Resources\SpamfilterUsers\Pages\EditSpamfilterUser;
use App\Filament\Resources\SpamfilterUsers\Pages\ListSpamfilterUsers;
use App\Filament\Resources\SpamfilterUsers\Schemas\SpamfilterUserForm;
use App\Filament\Resources\SpamfilterUsers\Tables\SpamfilterUsersTable;
use App\Models\SpamfilterUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SpamfilterUserResource extends Resource
{
    protected static ?string $model = SpamfilterUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?int $navigationSort = 9;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Benutzer', 'Spamfilter User');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Benutzer', 'Spamfilter Users');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Spamfilter-Benutzer', 'Spamfilter Users');
    }


    public static function form(Schema $schema): Schema
    {
        return SpamfilterUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpamfilterUsersTable::configure($table);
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
            'index' => ListSpamfilterUsers::route('/'),
            'create' => CreateSpamfilterUser::route('/create'),
            'edit' => EditSpamfilterUser::route('/{record}/edit'),
        ];
    }
}
