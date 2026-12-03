<?php

namespace App\Filament\Resources\WebDomains\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WebDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('domain')
                    ->label('Domain')
                    ->required()
                    ->maxLength(255),
                Select::make('php')
                    ->label('PHP Mode')
                    ->options([
                        'php-fpm' => 'PHP-FPM',
                        'no' => 'Disabled',
                    ])
                    ->default('php-fpm'),
                Select::make('ssl')
                    ->label('SSL')
                    ->options(['y' => 'Enabled', 'n' => 'Disabled'])
                    ->default('n'),
                Select::make('ssl_letsencrypt')
                    ->label("Let's Encrypt SSL")
                    ->options(['y' => 'Enabled', 'n' => 'Disabled'])
                    ->default('n'),
                TextInput::make('hd_quota')
                    ->label('Harddisk Quota (MB, -1 = unlimited)')
                    ->numeric()
                    ->default(-1),
                Select::make('active')
                    ->label('Active')
                    ->options(['y' => 'Yes', 'n' => 'No'])
                    ->default('y'),
            ]);
    }
}
