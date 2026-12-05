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
            Select::make('zone_id')
                ->label('Local DNS Zone')
                ->options(fn () => DnsZone::query()->pluck('origin', 'id'))
                ->searchable()
                ->required(),
            Select::make('provider_id')
                ->label('DNS Provider')
                ->options(fn () => DnsProvider::query()->where('active', 'y')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('external_zone_id')
                ->label('External Zone ID (e.g. Cloudflare Zone ID)')
                ->required()
                ->maxLength(128),
            Select::make('sync_mode')
                ->label('Sync Mode')
                ->options([
                    'push' => 'Push (RivoCP → Provider)',
                    'pull' => 'Pull (Provider → RivoCP)',
                    'bidirectional' => 'Bidirectional',
                ])
                ->default('push')
                ->required(),
            Toggle::make('proxied_default')
                ->label('Proxy A/AAAA/CNAME via Cloudflare by default')
                ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('zone.origin')->label('DNS Zone')->searchable()->sortable(),
                TextColumn::make('provider.name')->label('Provider')->badge()->color('warning'),
                TextColumn::make('external_zone_id')->label('External Zone ID')->limit(20),
                TextColumn::make('sync_mode')->label('Mode')->badge(),
                IconColumn::make('proxied_default')->label('CF Proxy')->boolean()->getStateUsing(fn ($record) => $record?->proxied_default === 'y'),
                TextColumn::make('last_synced_at')->label('Last Sync')->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('sync_now')
                    ->label('Sync Now')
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
