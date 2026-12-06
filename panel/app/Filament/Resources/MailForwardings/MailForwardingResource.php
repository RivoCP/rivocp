<?php

namespace App\Filament\Resources\MailForwardings;

use App\Support\RivoLang;

use App\Filament\Resources\MailForwardings\Pages\CreateMailForwarding;
use App\Filament\Resources\MailForwardings\Pages\EditMailForwarding;
use App\Filament\Resources\MailForwardings\Pages\ListMailForwardings;
use App\Filament\Resources\MailForwardings\Schemas\MailForwardingForm;
use App\Filament\Resources\MailForwardings\Tables\MailForwardingsTable;
use App\Models\MailForwarding;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MailForwardingResource extends Resource
{
    protected static ?string $model = MailForwarding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-Weiterleitung', 'Email Forwarding');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('E-Mail-Weiterleitungen', 'Aliases & Forwards');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Aliase & Weiterleitungen', 'Aliases & Forwards');
    }


    public static function form(Schema $schema): Schema
    {
        return MailForwardingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailForwardingsTable::configure($table);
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
            'index' => ListMailForwardings::route('/'),
            'create' => CreateMailForwarding::route('/create'),
            'edit' => EditMailForwarding::route('/{record}/edit'),
        ];
    }
}
