<?php

namespace App\Filament\Resources\Clients;

use App\Support\RivoLang;

use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Clients\Schemas\ClientForm;
use App\Filament\Resources\Clients\Tables\ClientsTable;
use App\Models\Client;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('clients');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Kunde}', '{Client}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Kunden}', '{Clients}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Kunden}', '{Clients}');
    }


    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isAdmin() || $user?->isReseller());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->where('limit_client', 0);
        $user = auth()->user();

        if ($user && ! $user->isAdmin()) {
            $query->where('parent_client_id', (int) $user->client_id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return ClientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientsTable::configure($table);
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
            'index' => ListClients::route('/'),
            'create' => CreateClient::route('/create'),
            'edit' => EditClient::route('/{record}/edit'),
        ];
    }
}
