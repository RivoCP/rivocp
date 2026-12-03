<?php

namespace App\Filament\Resources\DnsSlaves\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DnsSlavesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('origin')->label('Zone')->searchable()->sortable(),
                TextColumn::make('ns')->label('Primary NS IP')->searchable(),
                TextColumn::make('server_id')->label('Server ID')->sortable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => strtoupper((string) $record->active) === 'Y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
