<?php

namespace App\Filament\Resources\DnsZones\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DnsZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('origin')
                    ->label('Zone')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ns')
                    ->label('Primary NS')
                    ->searchable(),
                TextColumn::make('mbox')
                    ->label('Email')
                    ->toggleable(),
                TextColumn::make('serial')
                    ->label('Serial')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => strtoupper((string) $record->active) === 'Y'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
