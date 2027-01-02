<?php

namespace App\Filament\Resources\FtpUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FtpUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')->label(\App\Support\RivoLang::label('FTP-Benutzername', 'FTP Username'))->searchable()->sortable(),
                TextColumn::make('dir')->label(\App\Support\RivoLang::label('Verzeichnis', 'Directory'))->searchable(),
                TextColumn::make('quota_size')->label(\App\Support\RivoLang::label('Speicherlimit (MB)', 'Quota (MB)'))->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
