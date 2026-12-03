<?php

namespace App\Filament\Resources\MailGets\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MailGetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->label('Protocol')->badge(),
                TextColumn::make('source_server')->label('Source Server')->searchable(),
                TextColumn::make('source_username')->label('Source User')->searchable(),
                TextColumn::make('destination')->label('Destination Mailbox')->searchable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
