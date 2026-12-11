<?php

namespace App\Filament\Resources\DnsZones\Schemas;

use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DnsZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('DNS Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('dns'))
                ->default(1)
                ->required(),
            TextInput::make('origin')->label('Zone (Domain with trailing dot)')->required()->placeholder('example.com.'),
            TextInput::make('ns')->label('Primary Nameserver')->required()->placeholder('ns1.example.com.'),
            TextInput::make('mbox')->label('Admin Email (dot notation)')->required()->placeholder('hostmaster.example.com.'),
            TextInput::make('refresh')->numeric()->default(7200),
            TextInput::make('retry')->numeric()->default(540),
            TextInput::make('expire')->numeric()->default(604800),
            TextInput::make('minimum')->numeric()->default(3600),
            TextInput::make('ttl')->label('Default TTL')->numeric()->default(3600),
            TextInput::make('xfer')->label('Allow Zone Transfers (IPs)'),
            TextInput::make('also_notify')->label('Also Notify (IPs)'),
            Select::make('dnssec_wanted')->label('DNSSEC')->options(['Y' => 'Yes', 'N' => 'No'])->default('N'),
            Select::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->options(['Y' => 'Yes', 'N' => 'No'])->default('Y'),
        ]);
    }
}
