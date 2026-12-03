<?php

namespace App\Filament\Resources\SysLogs;

use App\Support\RivoLang;

use App\Filament\Resources\SysLogs\Pages\ListSysLogs;
use App\Filament\Resources\SysLogs\Tables\SysLogsTable;
use App\Models\SysLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SysLogResource extends Resource
{
    protected static ?string $model = SysLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('monitor');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('Show System-Log', 'System Log');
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
        return SysLogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSysLogs::route('/'),
        ];
    }
}
