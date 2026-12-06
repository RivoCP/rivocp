<?php

namespace App\Filament\Resources\DnsRecords\Schemas;

use App\Models\DnsZone;
use App\Support\RivoLang;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;

class DnsRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(RivoLang::label('DNS-Eintrag', 'DNS Record'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('DNS Server')
                        ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('dns'))
                        ->default(1)
                        ->required(),
                    Select::make('zone')
                        ->label('DNS Zone')
                        ->options(fn () => DnsZone::query()->pluck('origin', 'id'))
                        ->searchable()
                        ->live()
                        ->required(),
                    Select::make('type')
                        ->label(RivoLang::label('Typ', 'Type'))
                        ->options([
                            'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                            'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'PTR' => 'PTR',
                            'TLSA' => 'TLSA', 'SVCB' => 'SVCB (HTTP/3)', 'HTTPS' => 'HTTPS (HTTP/3)', 'OPENPGPKEY' => 'OPENPGPKEY (RFC 7929)',
                        ])
                        ->default('A')
                        ->live()
                        ->required(),
                    TextInput::make('name')
                        ->label(RivoLang::label('Hostname / Name', 'Hostname / Name'))
                        ->placeholder('www oder @')
                        ->required(),
                    TextInput::make('data')
                        ->label(RivoLang::label('Ziel / Wert (IP, Hostname, TXT)', 'Record Data / Target'))
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('aux')
                        ->label(RivoLang::label('Priorität (MX/SRV)', 'Priority (MX/SRV)'))
                        ->numeric()
                        ->default(0),
                    TextInput::make('ttl')
                        ->label('TTL (Sekunden)')
                        ->numeric()
                        ->default(3600),
                    Toggle::make('active')
                        ->label(RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state): bool => strtoupper((string) $state) === 'Y' || $state === true)
                        ->dehydrateStateUsing(fn ($state): string => $state ? 'Y' : 'N')
                        ->default(true),
                    Toggle::make('cf_proxied')
                        ->label(RivoLang::label('Cloudflare Proxy (Orange Cloud)', 'Cloudflare Proxy (Orange Cloud)'))
                        ->helperText(RivoLang::label('Nur für A / AAAA / CNAME in Cloudflare-Zonen aktivierbar.', 'Available for A / AAAA / CNAME records in Cloudflare-synced zones.'))
                        ->dehydrated(false)
                        ->afterStateHydrated(function (Toggle $component, $record): void {
                            if (! $record || ! DbSchema::hasTable('rivo_dns_record_meta')) {
                                return;
                            }
                            $meta = DB::table('rivo_dns_record_meta')->where('record_id', $record->id)->first();
                            if ($meta) {
                                $component->state($meta->proxied === 'y');
                            }
                        })
                        ->visible(fn (Get $get): bool => \App\Support\DnsModeResolver::isCloudflareActive()
                            && in_array(strtoupper((string) ($get('type') ?? 'A')), ['A', 'AAAA', 'CNAME'], true)),
                ]),
        ]);
    }
}
