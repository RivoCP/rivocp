<?php

namespace App\Filament\Resources\Resellers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResellersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client_id')->label('ID')->sortable(),
                TextColumn::make('company_name')->label('Company')->searchable()->sortable(),
                TextColumn::make('contact_name')->label('Contact')->searchable()->sortable(),
                TextColumn::make('username')->label('Username')->searchable()->sortable(),
                TextColumn::make('limit_client')->label('Max Clients')->sortable(),
                TextColumn::make('limit_web_domain')->label('Max Websites')->sortable(),
                TextColumn::make('limit_maildomain')->label('Max Mail Domains')->sortable(),
                IconColumn::make('canceled')->label('Active')->boolean()->getStateUsing(fn ($record): bool => $record->canceled !== 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
