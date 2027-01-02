<?php

namespace App\Filament\Resources\SysLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SysLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('syslog_id', 'desc')
            ->columns([
                TextColumn::make('tstamp')->label(\App\Support\RivoLang::label('Zeitpunkt', 'Time'))->dateTime('Y-m-d H:i:s')->sortable(),
                TextColumn::make('server_id')->label('Server')->sortable(),
                TextColumn::make('loglevel')
                    ->label(\App\Support\RivoLang::label('Stufe', 'Level'))
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        2 => 'danger',
                        1 => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (int $state): string => match ($state) {
                        2 => 'ERROR',
                        1 => 'WARN',
                        default => 'DEBUG',
                    }),
                TextColumn::make('message')->label(\App\Support\RivoLang::label('Nachricht', 'Message'))->searchable()->wrap(),
            ])
            ->filters([
                SelectFilter::make('loglevel')->options([
                    0 => 'Debug',
                    1 => 'Warning',
                    2 => 'Error',
                ]),
            ]);
    }
}
