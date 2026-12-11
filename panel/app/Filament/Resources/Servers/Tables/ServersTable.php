<?php

namespace App\Filament\Resources\Servers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('server_id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('server_name')
                    ->label('Hostname')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('web_server')->label('Web')->boolean(),
                IconColumn::make('mail_server')->label('Mail')->boolean(),
                IconColumn::make('dns_server')->label('DNS')->boolean(),
                IconColumn::make('db_server')->label('DB')->boolean(),
                IconColumn::make('firewall_server')->label('UFW')->boolean(),
                TextColumn::make('updated')
                    ->label('Datalog ID')
                    ->sortable(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
