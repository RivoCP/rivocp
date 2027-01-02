<?php

namespace App\Filament\Resources\MailForwardings\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MailForwardingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source')->label(\App\Support\RivoLang::label('Quelle', 'Source'))->searchable()->sortable(),
                TextColumn::make('destination')->label(\App\Support\RivoLang::label('Ziel', 'Destination'))->searchable()->limit(50),
                TextColumn::make('type')->badge()->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->filters([
                SelectFilter::make('type')->options([
                    'alias' => 'Alias',
                    'forward' => 'Forward',
                    'catchall' => 'Catchall',
                    'aliasdomain' => 'Alias Domain',
                ]),
            ])
            ->recordActions([EditAction::make()]);
    }
}
