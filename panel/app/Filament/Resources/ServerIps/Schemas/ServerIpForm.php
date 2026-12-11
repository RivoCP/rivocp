<?php

namespace App\Filament\Resources\ServerIps\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServerIpForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Server')
                ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                ->required(),
            Select::make('ip_type')
                ->label('IP Type')
                ->options(['IPv4' => 'IPv4', 'IPv6' => 'IPv6'])
                ->default('IPv4')
                ->required(),
            TextInput::make('ip_address')->label(\App\Support\RivoLang::label('IP-Adresse', 'IP Address'))->required()->maxLength(39),
            Select::make('virtualhost')->label('NameVirtualHost')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
            TextInput::make('virtualhost_port')->label('HTTP NameVirtualHost Ports')->default('80,443'),
        ]);
    }
}
