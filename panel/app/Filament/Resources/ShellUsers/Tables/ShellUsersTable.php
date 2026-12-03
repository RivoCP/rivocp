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
                TextColumn::make('username')->label('Shell Username')->searchable()->sortable(),
                TextColumn::make('chroot')->label('Chroot')->badge(),
                TextColumn::make('dir')->label('Home Directory')->searchable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
