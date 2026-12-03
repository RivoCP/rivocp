<?php

namespace App\Filament\Resources\ServerIps;

use App\Support\RivoLang;

use App\Filament\Resources\ServerIps\Pages\CreateServerIp;
use App\Filament\Resources\ServerIps\Pages\EditServerIp;
use App\Filament\Resources\ServerIps\Pages\ListServerIps;
use App\Filament\Resources\ServerIps\Schemas\ServerIpForm;
use App\Filament\Resources\ServerIps\Tables\ServerIpsTable;
use App\Models\ServerIp;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ServerIpResource extends Resource
{
    protected static ?string $model = ServerIp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::t('Server IP addresses', 'Server IP Addresses');
    }


    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return ServerIpForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServerIpsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServerIps::route('/'),
            'create' => CreateServerIp::route('/create'),
            'edit' => EditServerIp::route('/{record}/edit'),
        ];
    }
}
