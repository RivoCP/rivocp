<?php

namespace App\Filament\Resources\MailTransports;

use App\Support\RivoLang;

use App\Filament\Resources\MailTransports\Pages\CreateMailTransport;
use App\Filament\Resources\MailTransports\Pages\EditMailTransport;
use App\Filament\Resources\MailTransports\Pages\ListMailTransports;
use App\Filament\Resources\MailTransports\Schemas\MailTransportForm;
use App\Filament\Resources\MailTransports\Tables\MailTransportsTable;
use App\Models\MailTransport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MailTransportResource extends Resource
{
    protected static ?string $model = MailTransport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 11;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-Routing', 'Email Route');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-Routings', 'Email Routing');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-Routing', 'Email Routing');
    }


    public static function form(Schema $schema): Schema
    {
        return MailTransportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailTransportsTable::configure($table);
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
            'index' => ListMailTransports::route('/'),
            'create' => CreateMailTransport::route('/create'),
            'edit' => EditMailTransport::route('/{record}/edit'),
        ];
    }
}
