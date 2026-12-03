<?php

namespace App\Filament\Resources\ServerPhps\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServerPhpForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('web'))
                ->required(),
            TextInput::make('name')->label('PHP Name (e.g. PHP 8.5)')->required(),
            TextInput::make('php_fpm_init_script')->label('FPM Init Script')->placeholder('/etc/init.d/php8.5-fpm'),
            TextInput::make('php_fpm_ini_dir')->label('FPM php.ini Dir')->placeholder('/etc/php/8.5/fpm'),
            TextInput::make('php_fpm_pool_dir')->label('FPM Pool Dir')->placeholder('/etc/php/8.5/fpm/pool.d'),
            TextInput::make('php_fpm_socket_dir')->label('FPM Socket Dir')->placeholder('/run/php'),
            TextInput::make('php_cli_binary')->label('CLI Binary')->placeholder('/usr/bin/php8.5'),
            Select::make('active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
