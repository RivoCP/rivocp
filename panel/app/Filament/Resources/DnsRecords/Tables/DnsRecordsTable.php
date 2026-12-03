<?php

namespace App\Filament\Resources\DnsRecords\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DnsRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('zone')->label('Zone ID')->sortable(),
                TextColumn::make('type')->badge()->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('data')->label('Data')->searchable()->limit(60),
                TextColumn::make('aux')->label('Priority'),
                TextColumn::make('ttl')->label('TTL'),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => strtoupper((string) $record->active) === 'Y'),
            ])
            ->filters([
                SelectFilter::make('type')->options([
                    'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                    'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'TLSA' => 'TLSA',
                ]),
            ])
            ->recordActions([EditAction::make()]);
    }
}
