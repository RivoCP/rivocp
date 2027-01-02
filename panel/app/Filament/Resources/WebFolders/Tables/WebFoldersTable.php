<?php

namespace App\Filament\Resources\WebFolders\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebFoldersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine geschützten Verzeichnisse', 'No protected folders'))
            ->columns([
                TextColumn::make('parent_domain_id')->label(\App\Support\RivoLang::label('Website-ID', 'Website ID'))->sortable(),
                TextColumn::make('path')->label(\App\Support\RivoLang::label('Geschützter Pfad', 'Protected Path'))->searchable()->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
