<?php

namespace App\Filament\Resources\SysDatalogs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SysDatalogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('datalog_id', 'desc')
            ->columns([
                TextColumn::make('datalog_id')->label('ID')->sortable(),
                TextColumn::make('tstamp')->label(\App\Support\RivoLang::label('Zeitpunkt', 'Time'))->dateTime('Y-m-d H:i:s')->sortable(),
                TextColumn::make('server_id')->label('Server')->sortable(),
                TextColumn::make('dbtable')->label(\App\Support\RivoLang::label('Tabelle', 'Table'))->searchable()->badge()->color('gray'),
                TextColumn::make('dbidx')->label(\App\Support\RivoLang::label('Eintrag', 'Record'))->searchable(),
                TextColumn::make('action')
                    ->label(\App\Support\RivoLang::label('Aktion', 'Action'))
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
                TextColumn::make('user')->label(\App\Support\RivoLang::label('Benutzer', 'User'))->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match (strtolower((string) $state)) {
                        'ok', 'completed', 'done', 'success' => 'success',
                        'error', 'failed', 'fatal' => 'danger',
                        'warning', 'warn', 'pending', 'queued', 'running', 'processing' => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn ($record): ?string => ! empty($record?->error) ? (string) $record->error : null),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'ok' => 'OK',
                    'warning' => 'Warning',
                    'error' => 'Error',
                ]),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('')
                    ->tooltip('Eintrag löschen')
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
                ]),
            ]);
    }
}
