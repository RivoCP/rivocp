<?php

namespace App\Filament\Resources\SpamfilterUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SpamfilterUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Email / Domain')->searchable()->sortable(),
                TextColumn::make('fullname')->label('Name')->searchable(),
                TextColumn::make('priority')->label(\App\Support\RivoLang::label('Priorität', 'Priority'))->sortable(),
                TextColumn::make('policy_id')->label('Policy ID')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
