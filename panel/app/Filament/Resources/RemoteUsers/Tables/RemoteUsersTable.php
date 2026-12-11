<?php

namespace App\Filament\Resources\RemoteUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RemoteUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('remote_userid')->label('ID')->sortable(),
                TextColumn::make('remote_username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->searchable()->sortable(),
                IconColumn::make('remote_access')->label(\App\Support\RivoLang::label('Fernzugriff', 'Remote Access'))->boolean()->getStateUsing(fn ($record): bool => $record->remote_access === 'y'),
                TextColumn::make('remote_ips')->label('Allowed IPs')->placeholder('Any'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
