<?php

namespace App\Filament\Resources\WebdavUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebdavUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')->label(\App\Support\RivoLang::label('WebDAV-Benutzername', 'WebDAV Username'))->searchable()->sortable(),
                TextColumn::make('dir')->label(\App\Support\RivoLang::label('Verzeichnis', 'Directory'))->searchable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
