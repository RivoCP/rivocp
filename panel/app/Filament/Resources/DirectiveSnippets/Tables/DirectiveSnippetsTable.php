<?php

namespace App\Filament\Resources\DirectiveSnippets\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DirectiveSnippetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('type')->label(\App\Support\RivoLang::label('Typ', 'Type'))->badge()->sortable(),
                IconColumn::make('customer_viewable')->label('Customer Viewable')->boolean()->getStateUsing(fn ($record): bool => $record->customer_viewable === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
