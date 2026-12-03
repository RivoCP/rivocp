<?php

namespace App\Filament\Resources\RivoUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RivoUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('userid')->label('ID')->sortable(),
                TextColumn::make('username')->label('Username')->searchable()->sortable(),
                TextColumn::make('typ')->label('Role')->badge()->color(fn (string $state): string => $state === 'admin' ? 'danger' : 'info'),
                TextColumn::make('language')->label('Language')->badge(),
                IconColumn::make('active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
