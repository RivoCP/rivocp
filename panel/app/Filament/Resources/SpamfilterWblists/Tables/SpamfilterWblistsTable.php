<?php

namespace App\Filament\Resources\SpamfilterWblists\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SpamfilterWblistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('wb')
                    ->label('List')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'W' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => $state === 'W' ? 'Whitelist' : 'Blacklist'),
                TextColumn::make('email')->label('Sender Pattern')->searchable()->sortable(),
                TextColumn::make('priority')->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
