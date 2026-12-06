<?php

namespace App\Filament\Resources\DnsSlaves;

use App\Support\RivoLang;

use App\Filament\Resources\DnsSlaves\Pages\CreateDnsSlave;
use App\Filament\Resources\DnsSlaves\Pages\EditDnsSlave;
use App\Filament\Resources\DnsSlaves\Pages\ListDnsSlaves;
use App\Filament\Resources\DnsSlaves\Schemas\DnsSlaveForm;
use App\Filament\Resources\DnsSlaves\Tables\DnsSlavesTable;
use App\Models\DnsSlave;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DnsSlaveResource extends Resource
{
    protected static ?string $model = DnsSlave::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare2Stack;

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return ! \App\Support\DnsModeResolver::isCloudflareActive();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('dns');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Sekundäre DNS-Zone', 'Secondary DNS Zone');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Sekundäre DNS-Zonen', 'Secondary DNS Zones');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Sekundäre DNS-Zonen', 'Secondary DNS Zones');
    }


    public static function form(Schema $schema): Schema
    {
        return DnsSlaveForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DnsSlavesTable::configure($table);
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
            'index' => ListDnsSlaves::route('/'),
            'create' => CreateDnsSlave::route('/create'),
            'edit' => EditDnsSlave::route('/{record}/edit'),
        ];
    }
}
