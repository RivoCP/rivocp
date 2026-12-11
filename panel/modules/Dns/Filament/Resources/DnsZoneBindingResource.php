<?php

namespace RivoCP\Dns\Filament\Resources;

use App\Models\DnsZone;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Filament\Resources\Pages\CreateDnsZoneBinding;
use RivoCP\Dns\Filament\Resources\Pages\EditDnsZoneBinding;
use RivoCP\Dns\Filament\Resources\Pages\ListDnsZoneBindings;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;

class DnsZoneBindingResource extends Resource
{
    protected static ?string $model = DnsZoneBinding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    protected static ?int $navigationSort = 5;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('dns');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('DNS-Zonen-Sync', 'DNS Zone Sync');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('DNS-Zonen-Sync', 'DNS Zone Syncs');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Cloudflare / Externer Zonen-Sync', 'Cloudflare / External Zone Sync');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(RivoLang::label('Cloudflare / Externer Zonen-Sync', 'Cloudflare / External Zone Sync'))
                ->columns(2)
                ->schema([
                    Select::make('zone_id')
                        ->label('Local DNS Zone')
                        ->options(fn () => DnsZone::query()->pluck('origin', 'id'))
                        ->searchable()
                        ->live()
                        ->required(),
                    Select::make('provider_id')
                        ->label('DNS Provider')
                        ->options(fn () => DnsProvider::query()->where('active', 'y')->pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->required(),
                    TextInput::make('external_zone_id')
                        ->label('External Zone ID (e.g. Cloudflare Zone ID)')
                        ->hintAction(
                            Action::make('detect_cf_zone_id')
                                ->label(RivoLang::label('Zone-ID automatisch ermitteln', 'Auto-Detect Zone ID'))
                                ->icon(Heroicon::OutlinedMagnifyingGlass)
                                ->action(function (Get $get, Set $set): void {
                                    $zone = DnsZone::query()->find((int) ($get('zone_id') ?: 0));
                                    $provider = DnsProvider::query()->find((int) ($get('provider_id') ?: 0));
                                    if (! $zone || ! $provider || $provider->driver !== 'cloudflare') {
                                        Notification::make()
                                            ->title(RivoLang::label('Bitte zuerst lokale Zone & Cloudflare-Anbieter wählen', 'Select local zone & Cloudflare provider first'))
                                            ->warning()
                                            ->send();

                                        return;
                                    }

                                    $domain = rtrim(strtolower((string) $zone->origin), '.');
                                    $zones = app(CloudflareDnsDriver::class)->listRemoteZones($provider);
                                    $match = collect($zones)->first(fn (array $z): bool => strtolower((string) ($z['name'] ?? '')) === $domain);

                                    if (is_array($match) && ! empty($match['id'])) {
                                        $set('external_zone_id', (string) $match['id']);
                                        Notification::make()
                                            ->title(RivoLang::label("Cloudflare Zone-ID gefunden ({$domain})", "Cloudflare Zone ID found ({$domain})"))
                                            ->body((string) $match['id'])
                                            ->success()
                                            ->send();
                                    } else {
                                        Notification::make()
                                            ->title(RivoLang::label("Zone {$domain} nicht bei Cloudflare gefunden", "Zone {$domain} not found in Cloudflare"))
                                            ->warning()
                                            ->send();
                                    }
                                })
                        )
                        ->required()
                        ->maxLength(128),
                    Select::make('sync_mode')
                        ->label('Sync Mode')
                        ->options([
                            'push' => 'Push (RivoCP → Provider)',
                            'pull' => 'Pull (Provider → RivoCP)',
                            'bidirectional' => 'Bidirectional',
                        ])
                        ->default('bidirectional')
                        ->required(),
                    Toggle::make('proxied_default')
                        ->label('Proxy A/AAAA/CNAME via Cloudflare by default')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('zone.origin')->label('DNS Zone')->searchable()->sortable(),
                TextColumn::make('provider.name')->label(\App\Support\RivoLang::label('Anbieter', 'Provider'))->badge()->color('warning'),
                TextColumn::make('external_zone_id')->label('External Zone ID')->limit(20),
                TextColumn::make('sync_mode')->label(\App\Support\RivoLang::label('Modus', 'Mode'))->badge(),
                IconColumn::make('proxied_default')->label('CF Proxy')->boolean()->getStateUsing(fn ($record) => $record?->proxied_default === 'y'),
                TextColumn::make('last_synced_at')->label(\App\Support\RivoLang::label('Letzter Sync', 'Last Sync'))->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('pull_now')
                    ->label(RivoLang::label('Pull (CF → RivoCP)', 'Pull (CF → RivoCP)'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('warning')
                    ->action(function (DnsZoneBinding $record) {
                        $zone = $record->zone;
                        $provider = $record->provider;
                        if (! $zone || ! $provider || $provider->driver !== 'cloudflare') {
                            Notification::make()->title('Pull skipped — requires active Cloudflare binding')->warning()->send();

                            return;
                        }
                        $res = app(CloudflareDnsDriver::class)->pullZoneRecords($provider, $zone, $record);
                        Notification::make()
                            ->title(RivoLang::label("Cloudflare Pull abgeschlossen ({$res['total']} Einträge)", "Cloudflare Pull Complete ({$res['total']} records)"))
                            ->body(RivoLang::label("Neu: {$res['imported']} · Aktualisiert: {$res['updated']} · Entfernt: {$res['removed']}", "Imported: {$res['imported']} · Updated: {$res['updated']} · Removed: {$res['removed']}"))
                            ->status(empty($res['errors']) ? 'success' : 'danger')
                            ->send();
                    }),
                Action::make('sync_now')
                    ->label(RivoLang::label('Push (RivoCP → CF)', 'Push (RivoCP → CF)'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('info')
                    ->action(function (DnsZoneBinding $record) {
                        $zone = $record->zone;
                        $provider = $record->provider;
                        if (! $zone || ! $provider || $provider->driver !== 'cloudflare') {
                            Notification::make()->title('Sync skipped — requires active Cloudflare binding')->warning()->send();

                            return;
                        }
                        $res = app(CloudflareDnsDriver::class)->syncZone($provider, $zone, $record);
                        Notification::make()
                            ->title('Cloudflare Sync Complete')
                            ->body("Synced {$res['synced']} record(s). Errors: " . count($res['errors']))
                            ->status(empty($res['errors']) ? 'success' : 'warning')
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDnsZoneBindings::route('/'),
            'create' => CreateDnsZoneBinding::route('/create'),
            'edit' => EditDnsZoneBinding::route('/{record}/edit'),
        ];
    }
}
