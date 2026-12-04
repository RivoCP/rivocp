<?php

namespace App\Filament\Resources\MailDomains;

use App\Support\RivoLang;

use App\Filament\Resources\MailDomains\Pages\CreateMailDomain;
use App\Filament\Resources\MailDomains\Pages\EditMailDomain;
use App\Filament\Resources\MailDomains\Pages\ListMailDomains;
use App\Filament\Resources\MailDomains\Schemas\MailDomainForm;
use App\Filament\Resources\MailDomains\Tables\MailDomainsTable;
use App\Models\MailDomain;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MailDomainResource extends Resource
{
    protected static ?string $model = MailDomain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{E-Mail-Domain}', '{Mail Domain}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{E-Mail-Domains}', '{Mail Domains}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{E-Mail-Domains}', '{Mail Domains}');
    }


    public static function form(Schema $schema): Schema
    {
        return MailDomainForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailDomainsTable::configure($table);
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
            'index' => ListMailDomains::route('/'),
            'create' => CreateMailDomain::route('/create'),
            'edit' => EditMailDomain::route('/{record}/edit'),
        ];
    }
}
