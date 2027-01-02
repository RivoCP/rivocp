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
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine sekundären DNS-Zonen', 'No secondary DNS zones'))
            ->columns([
                TextColumn::make('origin')->label('Zone')->searchable()->sortable(),
                TextColumn::make('ns')->label(\App\Support\RivoLang::label('Primäre NS-IP', 'Primary NS IP'))->searchable(),
                TextColumn::make('server_id')->label(\App\Support\RivoLang::label('Server-ID', 'Server ID'))->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => strtoupper((string) $record->active) === 'Y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
