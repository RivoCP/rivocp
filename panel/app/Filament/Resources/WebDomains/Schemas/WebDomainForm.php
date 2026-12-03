<?php

namespace App\Filament\Resources\WebDomains\Schemas;

use App\Models\Server;
use App\Models\ServerPhp;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class WebDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Website')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Domain & PHP')
                        ->columns(2)
                        ->schema([
                            Select::make('server_id')
                                ->label('Server')
                                ->options(fn () => Server::query()->where('web_server', 1)->pluck('server_name', 'server_id'))
                                ->default(1)
                                ->required(),
                            TextInput::make('domain')
                                ->label('Domain')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label('Type')
                                ->options([
                                    'vhost' => 'Website (vhost)',
                                    'vhostsubdomain' => 'Vhost Subdomain',
                                    'vhostalias' => 'Vhost Alias',
                                    'alias' => 'Alias Domain',
                                    'subdomain' => 'Subdomain',
                                ])
                                ->default('vhost'),
                            Select::make('subdomain')
                                ->label('Auto-Subdomain')
                                ->options(['none' => 'None', 'www' => 'www.', '*' => '*.'])
                                ->default('www'),
                            Select::make('php')
                                ->label('PHP Mode')
                                ->options(['php-fpm' => 'PHP-FPM', 'no' => 'Disabled'])
                                ->default('php-fpm'),
                            Select::make('server_php_id')
                                ->label('PHP Version')
                                ->options(fn () => [0 => 'System Default'] + ServerPhp::query()->where('active', 'y')->pluck('name', 'server_php_id')->all())
                                ->default(0),
                            TextInput::make('hd_quota')
                                ->label('Harddisk Quota (MB, -1 = unlimited)')
                                ->numeric()
                                ->default(-1),
                            TextInput::make('traffic_quota')
                                ->label('Traffic Quota (MB, -1 = unlimited)')
                                ->numeric()
                                ->default(-1),
                            Select::make('active')
                                ->label('Active')
                                ->options(['y' => 'Yes', 'n' => 'No'])
                                ->default('y'),
                        ]),
                    Tab::make("SSL & Let's Encrypt")
                        ->columns(2)
                        ->schema([
                            Select::make('ssl')->label('SSL')->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('n'),
                            Select::make('ssl_letsencrypt')->label("Let's Encrypt SSL")->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('n'),
                            Select::make('rewrite_to_https')->label('Rewrite HTTP to HTTPS')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
                            Select::make('enable_spdy')->label('HTTP/2')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                        ]),
                    Tab::make('Redirect & Stats')
                        ->columns(2)
                        ->schema([
                            Select::make('redirect_type')
                                ->label('Redirect Type')
                                ->options([
                                    '' => 'No redirect',
                                    'no' => 'No flag',
                                    'R' => 'R (302)',
                                    'L' => 'L',
                                    'R,L' => 'R,L',
                                    'R=301,L' => 'R=301,L (Permanent)',
                                ])
                                ->default(''),
                            TextInput::make('redirect_path')->label('Redirect Path / URL'),
                            Select::make('stats_type')
                                ->label('Webstats Program')
                                ->options(['goaccess' => 'GoAccess', 'awstats' => 'AWStats', '' => 'None'])
                                ->default('goaccess'),
                        ]),
                    Tab::make('Options & Directives')
                        ->schema([
                            Textarea::make('apache_directives')
                                ->label('Apache2 Directives')
                                ->rows(6)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                            Textarea::make('nginx_directives')
                                ->label('NGINX Directives')
                                ->rows(6)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                            Textarea::make('custom_php_ini')
                                ->label('Custom php.ini Settings')
                                ->rows(6)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                        ]),
                ]),
        ]);
    }
}
