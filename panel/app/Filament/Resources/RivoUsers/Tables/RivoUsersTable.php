<?php

namespace App\Filament\Resources\RivoUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RivoUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('userid')->label('ID')->sortable(),
                TextColumn::make('username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->searchable()->sortable(),
                TextColumn::make('typ')->label(\App\Support\RivoLang::label('Rolle', 'Role'))->badge()->color(fn (string $state): string => $state === 'admin' ? 'danger' : 'info'),
                TextColumn::make('language')->label(\App\Support\RivoLang::label('Sprache', 'Language'))->badge(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
