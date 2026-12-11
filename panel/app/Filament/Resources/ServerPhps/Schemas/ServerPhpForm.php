<?php

namespace App\Filament\Resources\ServerPhps\Schemas;

use App\Services\ModuleRegistry;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use RivoCP\Web\Services\PhpVersionAutoConfigService;

class ServerPhpForm
{
    public static function configure(Schema $schema): Schema
    {
        $applyPreset = static function (Get $get, Set $set): void {
            $version = (string) ($get('preset_version') ?? '');
            if ($version === '') {
                return;
            }
            $osFamily = (string) ($get('preset_os') ?: 'debian');
            $preset = app(PhpVersionAutoConfigService::class)->buildPreset($version, $osFamily);

            $set('name', $preset['name']);
            $set('php_fpm_init_script', $preset['php_fpm_init_script']);
            $set('php_fpm_ini_dir', $preset['php_fpm_ini_dir']);
            $set('php_fpm_pool_dir', $preset['php_fpm_pool_dir']);
            $set('php_fpm_socket_dir', $preset['php_fpm_socket_dir']);
            $set('php_cli_binary', $preset['php_cli_binary']);
            $set('php_fastcgi_binary', $preset['php_fastcgi_binary']);
            $set('php_fastcgi_ini_dir', $preset['php_fastcgi_ini_dir']);
            $set('php_jk_section', $preset['php_jk_section']);
            $set('sortprio', $preset['sortprio']);
        };

        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Automatische PHP-Versions-Konfiguration', 'Automatic PHP Version Configuration'))
                ->description('Select a PHP version and OS family — all FPM, pool, socket, and CLI paths are auto-populated.')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Web Server')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                        ->default(1)
                        ->required(),
                    Select::make('preset_version')
                        ->label('Quick Auto-Fill PHP Version')
                        ->options([
                            '8.5' => 'PHP 8.5 (Latest)',
                            '8.4' => 'PHP 8.4',
                            '8.3' => 'PHP 8.3',
                            '8.2' => 'PHP 8.2',
                            '8.1' => 'PHP 8.1',
                        ])
                        ->placeholder('Choose version to auto-fill all paths...')
                        ->dehydrated(false)
                        ->live()
                        ->afterStateUpdated($applyPreset),
                    Select::make('preset_os')
                        ->label('OS Package Layout')
                        ->options([
                            'debian' => 'Debian / Ubuntu (Sury / Ondřej PPA)',
                            'rhel' => 'RHEL / AlmaLinux / Rocky Linux (Remi)',
                        ])
                        ->default('debian')
                        ->dehydrated(false)
                        ->live()
                        ->afterStateUpdated($applyPreset),
                    TextInput::make('name')
                        ->label('Display Name')
                        ->placeholder('PHP 8.5')
                        ->required(),
                    Select::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                        ->options(['y' => 'Yes', 'n' => 'No'])
                        ->default('y'),
                    TextInput::make('sortprio')
                        ->label('Sort Priority')
                        ->numeric()
                        ->default(10),
                ]),
            Section::make(\App\Support\RivoLang::label('Automatisch erkannte Pfade (Optional überschreiben)', 'Auto-Configured Paths (Optional Override)'))
                ->collapsed()
                ->columns(2)
                ->schema([
                    TextInput::make('php_fpm_init_script')->label('FPM Init Script / Service')->placeholder('php8.5-fpm'),
                    TextInput::make('php_fpm_ini_dir')->label('FPM php.ini Dir')->placeholder('/etc/php/8.5/fpm'),
                    TextInput::make('php_fpm_pool_dir')->label('FPM Pool Dir')->placeholder('/etc/php/8.5/fpm/pool.d'),
                    TextInput::make('php_fpm_socket_dir')->label('FPM Socket Dir')->placeholder('/var/lib/php8.5-fpm'),
                    TextInput::make('php_cli_binary')->label('CLI Binary')->placeholder('/usr/bin/php8.5'),
                    TextInput::make('php_fastcgi_binary')->label('FastCGI Binary')->placeholder('/usr/bin/php-cgi8.5'),
                    TextInput::make('php_fastcgi_ini_dir')->label('FastCGI php.ini Dir')->placeholder('/etc/php/8.5/cgi'),
                    TextInput::make('php_jk_section')->label('Jailkit Section')->placeholder('php8.5'),
                ]),
        ]);
    }
}
