<?php

namespace App\Filament\Resources\MailUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MailUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('name')->label('Real Name')->searchable()->toggleable(),
                TextColumn::make('quota')->label('Quota (Bytes)')->sortable(),
                IconColumn::make('autoresponder')->label('Autoresponder')->boolean()->getStateUsing(fn ($record): bool => $record->autoresponder === 'y'),
                IconColumn::make('move_junk')->label('Move Junk')->boolean()->getStateUsing(fn ($record): bool => $record->move_junk === 'y'),
                IconColumn::make('postfix')->label('Active')->boolean()->getStateUsing(fn ($record): bool => $record->postfix === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
