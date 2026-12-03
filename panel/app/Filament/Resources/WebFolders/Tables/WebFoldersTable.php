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
            ->columns([
                TextColumn::make('parent_domain_id')->label('Website ID')->sortable(),
                TextColumn::make('path')->label('Protected Path')->searchable()->sortable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
