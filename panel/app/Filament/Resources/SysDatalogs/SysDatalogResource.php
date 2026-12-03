<?php

namespace App\Filament\Resources\SysDatalogs;

use App\Filament\Resources\SysDatalogs\Pages\ListSysDatalogs;
use App\Filament\Resources\SysDatalogs\Tables\SysDatalogsTable;
use App\Models\SysDatalog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SysDatalogResource extends Resource
{
    protected static ?string $model = SysDatalog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Monitor';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Job Queue (Datalog)';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return SysDatalogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSysDatalogs::route('/'),
        ];
    }
}
