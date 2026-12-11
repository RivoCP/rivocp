<?php

namespace App\Filament\Resources\Firewalls\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FirewallForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Server')
                ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                ->required(),
            TextInput::make('tcp_port')
                ->label('Open TCP Ports (comma-separated)')
                ->default('20,21,22,25,53,80,110,143,443,465,587,993,995,8080,8081')
                ->columnSpanFull(),
            TextInput::make('udp_port')
                ->label('Open UDP Ports (comma-separated)')
                ->default('53,443')
                ->columnSpanFull(),
            Select::make('active')->label(\App\Support\RivoLang::label('Firewall aktiv (UFW)', 'Firewall Active (UFW)'))->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
