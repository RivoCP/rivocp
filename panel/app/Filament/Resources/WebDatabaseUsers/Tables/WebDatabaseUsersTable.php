<?php

namespace App\Filament\Resources\WebDatabaseUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebDatabaseUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('database_user_id')->label('ID')->sortable(),
                TextColumn::make('database_user')->label(\App\Support\RivoLang::label('Datenbank-Benutzer', 'Database User'))->searchable()->sortable(),
                TextColumn::make('server_id')->label(\App\Support\RivoLang::label('Server-ID', 'Server ID'))->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
