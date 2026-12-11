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
                TextColumn::make('type')->label(\App\Support\RivoLang::label('Protokoll', 'Protocol'))->badge(),
                TextColumn::make('source_server')->label(\App\Support\RivoLang::label('Quell-Server', 'Source Server'))->searchable(),
                TextColumn::make('source_username')->label(\App\Support\RivoLang::label('Quell-Benutzer', 'Source User'))->searchable(),
                TextColumn::make('destination')->label('Destination Mailbox')->searchable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
