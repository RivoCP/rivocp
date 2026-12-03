<?php

namespace App\Filament\Resources\IspconfigUsers;

use App\Filament\Resources\IspconfigUsers\Pages\CreateIspconfigUser;
use App\Filament\Resources\IspconfigUsers\Pages\EditIspconfigUser;
use App\Filament\Resources\IspconfigUsers\Pages\ListIspconfigUsers;
use App\Filament\Resources\IspconfigUsers\Schemas\IspconfigUserForm;
use App\Filament\Resources\IspconfigUsers\Tables\IspconfigUsersTable;
use App\Models\IspconfigUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IspconfigUserResource extends Resource
{
    protected static ?string $model = IspconfigUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'CP Users';

    protected static ?string $modelLabel = 'CP User';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return IspconfigUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IspconfigUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIspconfigUsers::route('/'),
            'create' => CreateIspconfigUser::route('/create'),
            'edit' => EditIspconfigUser::route('/{record}/edit'),
        ];
    }
}
