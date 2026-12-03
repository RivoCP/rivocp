<?php

namespace App\Filament\Resources\SysDatalogs;

use App\Support\RivoLang;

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

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('monitor');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('Show Jobqueue', 'Job Queue (Datalog)');
    }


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
