<?php

namespace App\Filament\Resources\WebDomains\Schemas;

use App\Models\ServerPhp;
use App\Support\RivoLang;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class WebDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Website')
                ->vertical()
                ->columnSpanFull()
                ->tabs([
                    Tab::make(RivoLang::label('Domain & PHP', 'Domain & PHP'))
                        ->icon(Heroicon::OutlinedGlobeAlt)
                        ->columns(2)
                        ->schema([
                            Select::make('server_id')
                                ->label('Server')
                                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('web'))
                                ->default(1)
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $set('server_php_id', 0);
                                })
                                ->required(),
                            TextInput::make('domain')
                                ->label('Domain')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label(RivoLang::label('Typ', 'Type'))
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
                                ->options(function (Get $get): array {
                                    $serverId = (int) ($get('server_id') ?: 1);
                                    $versions = ServerPhp::query()
                                        ->where('active', 'y')
                                        ->where('server_id', $serverId)
                                        ->orderBy('sortprio')
                                        ->orderBy('name')
                                        ->pluck('name', 'server_php_id')
                                        ->all();

                                    return [0 => 'System Default'] + $versions;
                                })
                                ->default(0),
                            TextInput::make('hd_quota')
                                ->label(RivoLang::label('Speicher-Quota (MB, -1 = unbegrenzt)', 'Harddisk Quota (MB, -1 = unlimited)'))
                                ->numeric()
                                ->default(-1),
                            TextInput::make('traffic_quota')
                                ->label(RivoLang::label('Traffic-Quota (MB, -1 = unbegrenzt)', 'Traffic Quota (MB, -1 = unlimited)'))
                                ->numeric()
                                ->default(-1),
                            Select::make('active')
                                ->label(RivoLang::label('Aktiv', 'Active'))
                                ->options(['y' => RivoLang::label('Ja', 'Yes'), 'n' => RivoLang::label('Nein', 'No')])
                                ->default('y'),
                            Toggle::make('enable_auto_ssl')
                                ->label(RivoLang::label("Let's Encrypt SSL & HTTPS-Redirect aktivieren", "Enable Let's Encrypt SSL & HTTPS Redirect"))
                                ->helperText(RivoLang::label(
                                    "Aktiviert SSL, Let's Encrypt und automatische HTTP→HTTPS-Weiterleitung direkt beim Erstellen.",
                                    "Enables SSL, Let's Encrypt, and automatic HTTP→HTTPS redirect right on creation."
                                ))
                                ->default(true)
                                ->live()
                                ->afterStateUpdated(function (?bool $state, Set $set): void {
                                    $val = $state ? 'y' : 'n';
                                    $set('ssl', $val);
                                    $set('ssl_letsencrypt', $val);
                                    $set('rewrite_to_https', $val);
                                })
                                ->visibleOn('create'),
                            Toggle::make('create_database')
                                ->label(RivoLang::label('Datenbank automatisch mit anlegen (MariaDB)', 'Automatically create Database (MariaDB)'))
                                ->helperText(RivoLang::label(
                                    'Legt automatisch eine passende MariaDB-Datenbank inkl. Benutzer & sicherem Passwort für diese Website an.',
                                    'Automatically provisions a matching MariaDB database with user & random password for this website.'
                                ))
                                ->default(false)
                                ->visibleOn('create'),
                            Toggle::make('create_mail_domain')
                                ->label(RivoLang::label('E-Mail-Domain automatisch mit anlegen', 'Automatically create Mail Domain'))
                                ->helperText(RivoLang::label(
                                    'Legt nach dem Erstellen der Website direkt die passende E-Mail-Domain (inkl. 2048-Bit DKIM) an.',
                                    'Automatically provisions a matching Mail Domain (with 2048-bit DKIM) for this domain.'
                                ))
                                ->default(false)
                                ->live()
                                ->visibleOn('create'),
                            Select::make('mail_server_id')
                                ->label(RivoLang::label('Mail-Server für E-Mail-Domain', 'Mail Server for Mail Domain'))
                                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                                ->default(function () {
                                    $options = app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail');
                                    $firstKey = array_key_first($options);

                                    return $firstKey !== null ? (int) $firstKey : 1;
                                })
                                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_mail_domain')),
                        ]),
                    Tab::make("SSL & Let's Encrypt")
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->columns(2)
                        ->schema([
                            Select::make('ssl')->label('SSL')->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('y'),
                            Select::make('ssl_letsencrypt')->label("Let's Encrypt SSL")->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('y'),
                            Select::make('rewrite_to_https')->label('Rewrite HTTP to HTTPS')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                            Select::make('enable_spdy')->label('HTTP/2')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                        ]),
                    Tab::make(RivoLang::label('Reverse Proxy & Web-Stack', 'Reverse Proxy & Web Stack'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->columns(2)
                        ->schema([
                            Select::make('profile_stack_mode')
                                ->label(RivoLang::label('Web-Stack Modus', 'Web Stack Mode'))
                                ->options([
                                    'nginx' => 'NGINX (Standard)',
                                    'apache2' => 'Apache2',
                                    'nginx_apache_hybrid' => 'NGINX + Apache2 Hybrid',
                                    'nginx_app_proxy' => 'App Reverse Proxy (Node / Go / Python)',
                                ])
                                ->default('nginx')
                                ->live(),
                            TextInput::make('profile_backend_port')
                                ->label(RivoLang::label('Backend App-Port (127.0.0.1)', 'Backend App Port (127.0.0.1)'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->placeholder('3000')
                                ->visible(fn (Get $get): bool => in_array((string) ($get('profile_stack_mode') ?? 'nginx'), ['nginx_apache_hybrid', 'nginx_app_proxy'], true)),
                            Toggle::make('profile_http3_quic')
                                ->label('HTTP/3 (QUIC)')
                                ->default(false),
                            Toggle::make('profile_static_cache')
                                ->label(RivoLang::label('Static File Cache (NGINX)', 'Static File Cache (NGINX)'))
                                ->default(false),
                            Toggle::make('profile_modsecurity')
                                ->label('ModSecurity WAF (OWASP CRS)')
                                ->default(false),
                            Toggle::make('profile_force_http11')
                                ->label('Force HTTP/1.1 (Safari 421 Fix)')
                                ->default(false),
                        ]),
                    Tab::make(RivoLang::label('Weiterleitung & Stats', 'Redirect & Stats'))
                        ->icon(Heroicon::OutlinedArrowUturnRight)
                        ->columns(2)
                        ->schema([
                            Select::make('redirect_type')
                                ->label(RivoLang::label('Weiterleitung', 'Redirect Type'))
                                ->options([
                                    '' => RivoLang::label('Keine Weiterleitung', 'No redirect'),
                                    'R=301,L' => '301 Permanent',
                                    'R' => '302 Temporary',
                                    'L' => 'Internal (L)',
                                    'R,L' => 'R,L',
                                    'no' => 'No flag',
                                ])
                                ->live()
                                ->default(''),
                            TextInput::make('redirect_path')
                                ->label(RivoLang::label('Ziel-URL / Pfad', 'Redirect Path / URL'))
                                ->visible(fn (Get $get): bool => trim((string) ($get('redirect_type') ?? '')) !== ''),
                            Select::make('stats_type')
                                ->label(RivoLang::label('Web-Statistik', 'Webstats Program'))
                                ->options(['goaccess' => 'GoAccess', 'awstats' => 'AWStats', '' => RivoLang::label('Keine', 'None')])
                                ->default('goaccess'),
                        ]),
                    Tab::make(RivoLang::label('NGINX / Apache2 Config', 'Options & Directives'))
                        ->icon(Heroicon::OutlinedCodeBracket)
                        ->schema([
                            Textarea::make('nginx_directives')
                                ->label('NGINX Directives')
                                ->rows(6)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                            Textarea::make('apache_directives')
                                ->label('Apache2 Directives')
                                ->rows(6)
                                ->extraInputAttributes(['class' => 'font-mono text-xs']),
                        ]),
                ]),
        ]);
    }
}
