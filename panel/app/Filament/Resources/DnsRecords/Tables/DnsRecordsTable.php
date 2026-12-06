<?php

namespace App\Filament\Resources\DnsRecords\Tables;

use App\Models\DnsRecord;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class DnsRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('dnsZone'))
            ->columns([
                TextColumn::make('dnsZone.origin')
                    ->label('Zone')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match (strtoupper($state)) {
                        'A', 'AAAA' => 'success',
                        'CNAME' => 'info',
                        'MX' => 'warning',
                        'TXT' => 'gray',
                        default => 'primary',
                    })
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('data')
                    ->label(RivoLang::label('Ziel / Wert', 'Data'))
                    ->searchable()
                    ->limit(55)
                    ->tooltip(fn ($record): ?string => (string) ($record?->data ?? '')),
                TextColumn::make('cf_proxy_status')
                    ->label('Proxy')
                    ->getStateUsing(function (DnsRecord $record): HtmlString {
                        if (! Schema::hasTable('rivo_dns_record_meta')) {
                            return new HtmlString('<span style="color:#94a3b8;">—</span>');
                        }
                        $meta = DB::table('rivo_dns_record_meta')->where('record_id', $record->id)->first();
                        if (! $meta) {
                            return new HtmlString('<span style="color:#94a3b8;font-size:12px;">BIND9</span>');
                        }
                        if ($meta->proxied === 'y') {
                            return WebDomainStatusInspector::renderBadge('Proxied', 'fa-solid fa-cloud', 'amber', 'Cloudflare Orange Cloud Proxy aktiv');
                        }

                        return WebDomainStatusInspector::renderBadge('DNS Only', 'fa-solid fa-cloud', 'slate', 'Cloudflare DNS Only');
                    })
                    ->html(),
                TextColumn::make('aux')
                    ->label('Prio')
                    ->toggleable(),
                TextColumn::make('ttl')
                    ->label('TTL')
                    ->sortable(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => strtoupper((string) ($record?->active ?? '')) === 'Y'),
            ])
            ->filters([
                SelectFilter::make('type')->options([
                    'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                    'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'TLSA' => 'TLSA',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
