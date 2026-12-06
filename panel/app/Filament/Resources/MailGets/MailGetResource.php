<?php

namespace App\Filament\Resources\MailGets;

use App\Support\RivoLang;

use App\Filament\Resources\MailGets\Pages\CreateMailGet;
use App\Filament\Resources\MailGets\Pages\EditMailGet;
use App\Filament\Resources\MailGets\Pages\ListMailGets;
use App\Filament\Resources\MailGets\Schemas\MailGetForm;
use App\Filament\Resources\MailGets\Tables\MailGetsTable;
use App\Models\MailGet;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MailGetResource extends Resource
{
    protected static ?string $model = MailGet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 5;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Fetchmail-Konto', 'Fetchmail Account');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Fetchmail-Konten', 'Fetchmail Accounts');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Fetchmail', 'Fetchmail');
    }


    public static function form(Schema $schema): Schema
    {
        return MailGetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailGetsTable::configure($table);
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
            'index' => ListMailGets::route('/'),
            'create' => CreateMailGet::route('/create'),
            'edit' => EditMailGet::route('/{record}/edit'),
        ];
    }
}
