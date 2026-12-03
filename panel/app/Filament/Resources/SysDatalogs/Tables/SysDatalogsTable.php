<?php

namespace App\Filament\Resources\SysDatalogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SysDatalogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('datalog_id', 'desc')
            ->columns([
                TextColumn::make('datalog_id')->label('ID')->sortable(),
                TextColumn::make('tstamp')->label('Time')->dateTime('Y-m-d H:i:s')->sortable(),
                TextColumn::make('server_id')->label('Server')->sortable(),
                TextColumn::make('dbtable')->label('Table')->searchable()->badge(),
                TextColumn::make('dbidx')->label('Record')->searchable(),
                TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'i' => 'success',
                        'u' => 'warning',
                        'd' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'i' => 'INSERT',
                        'u' => 'UPDATE',
                        'd' => 'DELETE',
                        default => $state,
                    }),
                TextColumn::make('user')->label('User')->searchable(),
                TextColumn::make('status')->badge(),
            ]);
    }
}
