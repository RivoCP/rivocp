<?php

namespace App\Filament\Resources\WebDatabases\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebDatabasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('database_name')->label('Database Name')->searchable()->sortable(),
                TextColumn::make('type')->label('Type')->badge()->sortable(),
                TextColumn::make('database_quota')->label('Quota (MB)')->sortable(),
                IconColumn::make('remote_access')->label('Remote')->boolean()->getStateUsing(fn ($record): bool => $record->remote_access === 'y'),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
