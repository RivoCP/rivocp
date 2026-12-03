<?php

namespace App\Filament\Resources\ServerPhps\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServerPhpsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('PHP Version')->searchable()->sortable(),
                TextColumn::make('server_id')->label('Server ID')->sortable(),
                TextColumn::make('php_fpm_init_script')->label('FPM Init Script')->searchable(),
                TextColumn::make('php_cli_binary')->label('CLI Binary')->toggleable(),
                IconColumn::make('active')->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
