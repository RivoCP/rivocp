<?php

namespace App\Filament\Resources\DnsZones;

use App\Filament\Resources\DnsZones\Pages\CreateDnsZone;
use App\Filament\Resources\DnsZones\Pages\EditDnsZone;
use App\Filament\Resources\DnsZones\Pages\ListDnsZones;
use App\Filament\Resources\DnsZones\RelationManagers\RecordsRelationManager;
use App\Filament\Resources\DnsZones\Schemas\DnsZoneForm;
use App\Filament\Resources\DnsZones\Tables\DnsZonesTable;
use App\Models\DnsZone;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DnsZoneResource extends Resource
{
    protected static ?string $model = DnsZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServer;

    protected static string|UnitEnum|null $navigationGroup = 'DNS';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return DnsZoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DnsZonesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RecordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDnsZones::route('/'),
            'create' => CreateDnsZone::route('/create'),
            'edit' => EditDnsZone::route('/{record}/edit'),
        ];
    }
}
