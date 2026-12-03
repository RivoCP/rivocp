<?php

namespace App\Filament\Resources\DnsSlaves\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DnsSlaveForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('DNS Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('dns'))
                ->default(1)
                ->required(),
            TextInput::make('origin')->label('Zone (with trailing dot)')->required()->placeholder('example.com.'),
            TextInput::make('ns')->label('Primary Nameserver IP')->required(),
            TextInput::make('xfer')->label('Allow Transfers (IPs)'),
            Select::make('active')->options(['Y' => 'Yes', 'N' => 'No'])->default('Y'),
        ]);
    }
}
