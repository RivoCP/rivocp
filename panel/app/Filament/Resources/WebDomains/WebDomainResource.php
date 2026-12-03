<?php

namespace App\Filament\Resources\WebDomains;

use App\Filament\Resources\WebDomains\Pages\CreateWebDomain;
use App\Filament\Resources\WebDomains\Pages\EditWebDomain;
use App\Filament\Resources\WebDomains\Pages\ListWebDomains;
use App\Filament\Resources\WebDomains\RelationManagers\DatabasesRelationManager;
use App\Filament\Resources\WebDomains\RelationManagers\FtpUsersRelationManager;
use App\Filament\Resources\WebDomains\Schemas\WebDomainForm;
use App\Filament\Resources\WebDomains\Tables\WebDomainsTable;
use App\Models\WebDomain;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WebDomainResource extends Resource
{
    protected static ?string $model = WebDomain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Sites';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Websites';

    public static function form(Schema $schema): Schema
    {
        return WebDomainForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WebDomainsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DatabasesRelationManager::class,
            FtpUsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebDomains::route('/'),
            'create' => CreateWebDomain::route('/create'),
            'edit' => EditWebDomain::route('/{record}/edit'),
        ];
    }
}
