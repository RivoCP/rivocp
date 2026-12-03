<?php

namespace App\Filament\Resources\MailDomains\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MailDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->label('Mail Domain')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('dkim')
                    ->label('DKIM')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->dkim === 'y'),
                TextColumn::make('dkim_selector')
                    ->label('DKIM Selector')
                    ->toggleable(),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
                TextColumn::make('server_id')
                    ->label('Server ID')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
