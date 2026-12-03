<?php

namespace App\Filament\Resources\ServerIps\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServerIpsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('server_id')->label('Server ID')->sortable(),
                TextColumn::make('ip_type')->label('Type')->badge(),
                TextColumn::make('ip_address')->label('IP Address')->searchable()->sortable(),
                TextColumn::make('virtualhost')->label('NameVirtualHost')->badge(),
                TextColumn::make('virtualhost_port')->label('Ports'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
