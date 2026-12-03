<?php

namespace App\Filament\Resources\DnsRecords;

use App\Filament\Resources\DnsRecords\Pages\CreateDnsRecord;
use App\Filament\Resources\DnsRecords\Pages\EditDnsRecord;
use App\Filament\Resources\DnsRecords\Pages\ListDnsRecords;
use App\Filament\Resources\DnsRecords\Schemas\DnsRecordForm;
use App\Filament\Resources\DnsRecords\Tables\DnsRecordsTable;
use App\Models\DnsRecord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DnsRecordResource extends Resource
{
    protected static ?string $model = DnsRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'DNS';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'DNS Records';

    public static function form(Schema $schema): Schema
    {
        return DnsRecordForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DnsRecordsTable::configure($table);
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
            'index' => ListDnsRecords::route('/'),
            'create' => CreateDnsRecord::route('/create'),
            'edit' => EditDnsRecord::route('/{record}/edit'),
        ];
    }
}
