<?php

namespace App\Filament\Resources\Servers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ServerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Server')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Services')
                            ->columns(2)
                            ->schema([
                                TextInput::make('server_name')
                                    ->label('Hostname')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Toggle::make('web_server')->label('Web Server (Apache2 / NGINX)'),
                                Toggle::make('mail_server')->label('Mail Server (Postfix / Dovecot / Rspamd)'),
                                Toggle::make('dns_server')->label('DNS Server (BIND9 / PowerDNS)'),
                                Toggle::make('db_server')->label('Database Server (MariaDB / MySQL / PostgreSQL)'),
                                Toggle::make('firewall_server')->label('Firewall (UFW)'),
                                Toggle::make('file_server')->label('File Server'),
                                Toggle::make('active')->label('Active')->default(true),
                            ]),
                        Tab::make('Server Config (INI)')
                            ->schema([
                                Textarea::make('config')
                                    ->label('Server Configuration (server / mail / web / dns / fastcgi / jailkit / cron / rescue)')
                                    ->rows(24)
                                    ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
