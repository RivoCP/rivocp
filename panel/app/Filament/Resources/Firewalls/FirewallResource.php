<?php

namespace App\Filament\Resources\Firewalls;

use App\Support\RivoLang;

use App\Filament\Resources\Firewalls\Pages\CreateFirewall;
use App\Filament\Resources\Firewalls\Pages\EditFirewall;
use App\Filament\Resources\Firewalls\Pages\ListFirewalls;
use App\Filament\Resources\Firewalls\Schemas\FirewallForm;
use App\Filament\Resources\Firewalls\Tables\FirewallsTable;
use App\Models\Firewall;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FirewallResource extends Resource
{
    protected static ?string $model = Firewall::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('security');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Firewall-Regel}', '{Firewall Rule}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Firewall-Regeln}', '{Firewall Rules}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Firewall (UFW)}', '{Firewall (UFW)}');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return FirewallForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FirewallsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFirewalls::route('/'),
            'create' => CreateFirewall::route('/create'),
            'edit' => EditFirewall::route('/{record}/edit'),
        ];
    }
}
