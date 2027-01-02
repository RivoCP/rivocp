<?php

namespace App\Livewire;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\WebDomain;
use App\Support\DnsAuditActionFactory;
use App\Support\DnsModeResolver;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;

class WebsiteDnsManager extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public WebDomain $record;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if (! $user->isAdmin()) {
            abort_unless(in_array((int) ($this->record->sys_groupid ?? 0), $user->accessibleGroupIds(), true), 403);
        }
    }

    public function resolveDnsZone(): ?DnsZone
    {
        if (! Schema::hasTable('dns_soa')) {
            return null;
        }

        $domain = strtolower(rtrim(trim((string) ($this->record->domain ?? '')), '.'));
        if ($domain === '') {
            return null;
        }

        // 1. Exact origin match (e.g. le-wi.xyz.)
        $zone = DnsZone::withoutGlobalScopes()
            ->with(Schema::hasTable('rivo_dns_zone_bindings') ? ['zoneBinding.provider'] : [])
            ->where('origin', $domain . '.')
            ->first();

        if ($zone) {
            return $zone;
        }

        // 2. Fallback to parent apex zone for subdomains (e.g. app.le-wi.xyz -> le-wi.xyz.)
        $parts = explode('.', $domain);
        while (count($parts) > 2) {
            array_shift($parts);
            $candidate = implode('.', $parts) . '.';
            $zone = DnsZone::withoutGlobalScopes()
                ->with(Schema::hasTable('rivo_dns_zone_bindings') ? ['zoneBinding.provider'] : [])
                ->where('origin', $candidate)
                ->first();
            if ($zone) {
                return $zone;
            }
        }

        return null;
    }

    public function hasActiveCloudflareProvider(): bool
    {
        return DnsModeResolver::isCloudflareActive();
    }

    public function table(Table $table): Table
    {
        $zone = $this->resolveDnsZone();
        $isCloudflare = (bool) ($zone && $zone->zoneBinding && $zone->zoneBinding->provider?->driver === 'cloudflare');
        $hasCfProvider = $this->hasActiveCloudflareProvider();

        return $table
            ->poll('15s')
            ->query(function () use ($zone): Builder {
                if (! $zone) {
                    return DnsRecord::query()->whereRaw('1 = 0');
                }

                return DnsRecord::query()->where('zone', $zone->id)->orderBy('type')->orderBy('name');
            })
            ->columns([
                TextColumn::make('type')
                    ->label(RivoLang::label('Typ', 'Type'))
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
                    ->formatStateUsing(function ($state) use ($zone): string {
                        $name = rtrim((string) $state, '.');
                        $origin = rtrim((string) ($zone?->origin ?? ''), '.');
                        if ($origin !== '' && $name === $origin) {
                            return '@';
                        }
                        if ($origin !== '' && str_ends_with($name, '.' . $origin)) {
                            return substr($name, 0, -(strlen($origin) + 1));
                        }

                        return $name;
                    })
                    ->tooltip(fn ($record): ?string => rtrim((string) ($record?->name ?? ''), '.'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('data')
                    ->label(RivoLang::label('Ziel / Wert', 'Target / Value'))
                    ->searchable()
                    ->limit(36)
                    ->wrap()
                    ->tooltip(fn ($record): ?string => (string) ($record?->data ?? '')),
                TextColumn::make('cf_proxy_status')
                    ->label('Proxy')
                    ->visible($isCloudflare)
                    ->getStateUsing(function (DnsRecord $record): HtmlString {
                        if (! Schema::hasTable('rivo_dns_record_meta')) {
                            return new HtmlString('<span style="color:#94a3b8;">—</span>');
                        }
                        $meta = DB::table('rivo_dns_record_meta')->where('record_id', $record->id)->first();
                        if ($meta && $meta->proxied === 'y') {
                            return WebDomainStatusInspector::renderBadge('Proxied', 'fa-solid fa-cloud', 'amber', 'Cloudflare Orange Cloud Proxy');
                        }

                        return WebDomainStatusInspector::renderBadge('DNS Only', 'fa-solid fa-cloud', 'slate', 'Cloudflare DNS Only');
                    })
                    ->html(),
                TextColumn::make('aux')
                    ->label('Prio')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ttl')
                    ->label('TTL')
                    ->formatStateUsing(fn ($state): string => ((int) $state) . 's')
                    ->sortable(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => strtoupper((string) ($record?->active ?? '')) === 'Y'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(RivoLang::label('Typ', 'Type'))
                    ->options([
                    'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                    'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'TLSA' => 'TLSA',
                ]),
            ])
            ->headerActions([
                CreateAction::make('create_dns_record')
                    ->label(RivoLang::label('Eintrag hinzufügen', 'Add Record'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(fn (): bool => $this->resolveDnsZone() !== null)
                    ->form(fn (): array => $this->recordFormSchema($isCloudflare))
                    ->mutateFormDataUsing(function (array $data): array {
                        $z = $this->resolveDnsZone();
                        $data['zone'] = (int) ($z?->id ?? 0);
                        $data['server_id'] = (int) ($z?->server_id ?: ($this->record->server_id ?: 1));
                        unset($data['cf_proxied']);

                        return $data;
                    })
                    ->after(function (DnsRecord $record, array $data): void {
                        $this->syncProxyFlag($record, (bool) ($data['cf_proxied'] ?? false));
                    }),
                Action::make('cf_pull_domain')
                    ->label(RivoLang::label('CF Sync', 'CF Sync'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('warning')
                    ->visible(fn (): bool => $isCloudflare)
                    ->action(function (): void {
                        $z = $this->resolveDnsZone();
                        $binding = $z?->zoneBinding;
                        if (! $z || ! $binding || ! $binding->provider) {
                            return;
                        }
                        $res = app(CloudflareDnsDriver::class)->pullZoneRecords($binding->provider, $z, $binding);
                        Notification::make()
                            ->title(RivoLang::label("Cloudflare aktualisiert ({$res['total']} Einträge)", "Cloudflare refreshed ({$res['total']} records)"))
                            ->body(RivoLang::label("Neu: {$res['imported']} · Aktualisiert: {$res['updated']} · Entfernt: {$res['removed']}", "Imported: {$res['imported']} · Updated: {$res['updated']} · Removed: {$res['removed']}"))
                            ->success()
                            ->send();
                    }),
                Action::make('import_domain_from_cf')
                    ->label(RivoLang::label('Aus Cloudflare laden', 'Import from Cloudflare'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('warning')
                    ->visible(fn (): bool => ! $isCloudflare && $hasCfProvider)
                    ->action(function (): void {
                        $provider = DnsProvider::query()->where('driver', 'cloudflare')->where('active', 'y')->first();
                        if (! $provider) {
                            return;
                        }
                        $domain = strtolower(rtrim(trim((string) $this->record->domain), '.'));
                        $res = app(CloudflareDnsDriver::class)->importManagedZones($provider, (int) ($this->record->server_id ?: 1), [$domain]);
                        if ($res['zones'] === 0) {
                            Notification::make()
                                ->title(RivoLang::label("Domain {$domain} nicht in Cloudflare gefunden", "Domain {$domain} not found in Cloudflare"))
                                ->warning()
                                ->send();

                            return;
                        }
                        Notification::make()
                            ->title(RivoLang::label("Cloudflare-Zone geladen ({$res['records']} Einträge)", "Cloudflare zone imported ({$res['records']} records)"))
                            ->success()
                            ->send();
                    }),
                Action::make('create_local_bind_zone')
                    ->label(RivoLang::label('Lokale DNS-Zone anlegen', 'Create Local DNS Zone'))
                    ->icon(Heroicon::OutlinedServer)
                    ->color('gray')
                    ->visible(fn (): bool => $zone === null && ! $hasCfProvider)
                    ->action(function (): void {
                        $domain = strtolower(rtrim(trim((string) $this->record->domain), '.'));
                        if ($domain === '') {
                            return;
                        }
                        DnsZone::withoutGlobalScopes()->firstOrCreate(
                            ['origin' => $domain . '.'],
                            [
                                'server_id' => (int) ($this->record->server_id ?: 1),
                                'ns' => 'ns1.' . $domain . '.',
                                'mbox' => 'hostmaster.' . $domain . '.',
                                'active' => 'Y',
                            ]
                        );
                        Notification::make()
                            ->title(RivoLang::label("Lokale DNS-Zone {$domain} angelegt", "Local DNS zone {$domain} created"))
                            ->success()
                            ->send();
                    }),
                DnsAuditActionFactory::make(fn (): ?DnsZone => $this->resolveDnsZone())
                    ->visible(fn (): bool => $this->resolveDnsZone() !== null),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Bearbeiten', 'Edit'))
                    ->form(fn (): array => $this->recordFormSchema($isCloudflare))
                    ->mutateRecordDataUsing(function (array $data, DnsRecord $record): array {
                        if (Schema::hasTable('rivo_dns_record_meta')) {
                            $meta = DB::table('rivo_dns_record_meta')->where('record_id', $record->id)->first();
                            $data['cf_proxied'] = $meta ? ($meta->proxied === 'y') : false;
                        }

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        unset($data['cf_proxied']);

                        return $data;
                    })
                    ->after(function (DnsRecord $record, array $data): void {
                        $this->syncProxyFlag($record, (bool) ($data['cf_proxied'] ?? false));
                    }),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Löschen', 'Delete')),
            ])
            ->emptyStateHeading($zone
                ? RivoLang::label('Keine DNS-Einträge vorhanden', 'No DNS records yet')
                : RivoLang::label('Noch keine DNS-Zone für diese Domain', 'No DNS zone for this domain yet'))
            ->emptyStateDescription($zone
                ? RivoLang::label('Legen Sie oben einen neuen DNS-Eintrag an.', 'Add a new DNS record above.')
                : ($hasCfProvider
                    ? RivoLang::label('Cloudflare-Modus aktiv — laden Sie die Zone oben direkt aus Cloudflare.', 'Cloudflare mode active — import the zone directly from Cloudflare above.')
                    : RivoLang::label('Legen Sie oben eine lokale BIND9-DNS-Zone für diese Domain an.', 'Create a local BIND9 DNS zone for this domain above.')));
    }

    /**
     * @return array<int, mixed>
     */
    private function recordFormSchema(bool $isCloudflare): array
    {
        return [
            Select::make('type')
                ->label(RivoLang::label('Typ', 'Type'))
                ->options([
                    'A' => 'A', 'AAAA' => 'AAAA', 'CNAME' => 'CNAME', 'MX' => 'MX',
                    'TXT' => 'TXT', 'NS' => 'NS', 'SRV' => 'SRV', 'CAA' => 'CAA', 'PTR' => 'PTR',
                    'TLSA' => 'TLSA', 'SVCB' => 'SVCB (HTTP/3)', 'HTTPS' => 'HTTPS (HTTP/3)',
                ])
                ->default('A')
                ->live()
                ->required(),
            TextInput::make('name')
                ->label(RivoLang::label('Hostname / Name', 'Hostname / Name'))
                ->placeholder('www oder @')
                ->required(),
            TextInput::make('data')
                ->label(RivoLang::label('Ziel / Wert', 'Target / Value'))
                ->required(),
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
                ->default(false)
                ->visible(fn (Get $get): bool => $isCloudflare && in_array(strtoupper((string) ($get('type') ?? 'A')), ['A', 'AAAA', 'CNAME'], true)),
        ];
    }

    private function syncProxyFlag(DnsRecord $record, bool $proxied): void
    {
        $zone = $this->resolveDnsZone();
        $binding = $zone?->zoneBinding;
        if (! $zone || ! $binding || ! $binding->provider || $binding->provider->driver !== 'cloudflare' || ! Schema::hasTable('rivo_dns_record_meta')) {
            return;
        }

        DB::table('rivo_dns_record_meta')->updateOrInsert(
            ['record_id' => $record->id, 'provider_id' => $binding->provider->id],
            ['proxied' => $proxied ? 'y' : 'n']
        );

        app(CloudflareDnsDriver::class)->upsertRecord($binding->provider, $zone, $binding, $record, $proxied);
    }

    public function render()
    {
        $zone = $this->resolveDnsZone();

        return view('livewire.website-dns-manager', [
            'zone' => $zone,
            'isCloudflare' => (bool) ($zone && $zone->zoneBinding && $zone->zoneBinding->provider?->driver === 'cloudflare'),
            'lastSyncedAt' => $zone?->zoneBinding?->last_synced_at,
        ]);
    }
}
