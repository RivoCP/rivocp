<?php

namespace App\Filament\Resources\DnsRecords\Schemas;

use App\Models\DnsZone;
use App\Models\Server;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DnsRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('DNS Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('dns'))
                ->default(1)
                ->required(),
            Select::make('zone')
                ->label('DNS Zone')
                ->options(fn () => DnsZone::query()->pluck('origin', 'id'))
                ->searchable()
                ->required(),
            Select::make('type')->options([
                'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'PTR' => 'PTR',
                'TLSA' => 'TLSA', 'SVCB' => 'SVCB (HTTP/3)', 'HTTPS' => 'HTTPS (HTTP/3)', 'OPENPGPKEY' => 'OPENPGPKEY (RFC 7929)',
            ])->default('A')->required(),
            TextInput::make('name')->label('Hostname / Name')->required(),
            TextInput::make('data')->label('Record Data / Target')->required()->columnSpanFull(),
            TextInput::make('aux')->label('Priority')->numeric()->default(0),
            TextInput::make('ttl')->label('TTL (seconds)')->numeric()->default(3600),
            Select::make('active')->options(['Y' => 'Yes', 'N' => 'No'])->default('Y'),
        ]);
    }
}
