<?php

namespace App\Filament\Resources\ShellUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShellUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')->label(\App\Support\RivoLang::label('Shell-Benutzername', 'Shell Username'))->searchable()->sortable(),
                TextColumn::make('chroot')->label('Chroot')->badge(),
                TextColumn::make('dir')->label(\App\Support\RivoLang::label('Heimverzeichnis', 'Home Directory'))->searchable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
