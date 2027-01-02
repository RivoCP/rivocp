<?php

namespace App\Filament\Resources\Firewalls\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FirewallsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('server_id')->label(\App\Support\RivoLang::label('Server-ID', 'Server ID'))->sortable(),
                TextColumn::make('tcp_port')->label(\App\Support\RivoLang::label('Offene TCP-Ports', 'Open TCP Ports'))->limit(60),
                TextColumn::make('udp_port')->label(\App\Support\RivoLang::label('Offene UDP-Ports', 'Open UDP Ports'))->limit(40),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record->active === 'y'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
