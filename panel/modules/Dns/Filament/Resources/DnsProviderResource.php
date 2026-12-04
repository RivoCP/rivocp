<?php

namespace RivoCP\Dns\Filament\Resources;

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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Drivers\LocalDatalogDnsDriver;
use RivoCP\Dns\Filament\Resources\Pages\CreateDnsProvider;
use RivoCP\Dns\Filament\Resources\Pages\EditDnsProvider;
use RivoCP\Dns\Filament\Resources\Pages\ListDnsProviders;
use RivoCP\Dns\Models\DnsProvider;

class DnsProviderResource extends Resource
{
    protected static ?string $model = DnsProvider::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloud;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('dns');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{DNS-Anbieter}', '{DNS Provider}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{DNS-Anbieter}', '{DNS Providers}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{DNS-Anbieter (Cloudflare / BIND9)}', '{DNS Providers (Cloudflare / BIND9)}');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('DNS Provider Configuration')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Provider Name')
                        ->placeholder('Cloudflare Production')
                        ->required()
                        ->maxLength(128),
                    Select::make('driver')
                        ->label('DNS Engine / Provider')
                        ->options([
                            'cloudflare' => 'Cloudflare DNS (v4 API + acme.sh dns_cf)',
                            'bind9' => 'BIND9 (Local Multi-Server)',
                            'powerdns' => 'PowerDNS (Local Multi-Server)',
                        ])
                        ->default('cloudflare')
                        ->required(),
                    TextInput::make('plain_api_token')
                        ->label('API Token (encrypted at rest)')
                        ->password()
                        ->revealable()
                        ->helperText('For Cloudflare: scoped Zone:Read + DNS:Edit token. Leave blank on edit to keep existing token.'),
                    TextInput::make('account_id')
                        ->label('Account ID (optional)')
                        ->maxLength(128),
                    Toggle::make('default_proxied')
                        ->label('Proxy A/AAAA/CNAME through Cloudflare by default')
                        ->formatStateUsing(fn ($state) => $state === 'y')
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('active')
                        ->label('Active')
                        ->formatStateUsing(fn ($state) => $state === 'y')
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Provider')->searchable()->sortable(),
                TextColumn::make('driver')->label('Driver')->badge()->color(fn (?string $state) => match ($state) {
                    'cloudflare' => 'warning',
                    'powerdns' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('account_id')->label('Account ID')->placeholder('-'),
                IconColumn::make('default_proxied')->label('CF Proxy')->boolean()->getStateUsing(fn ($r) => $r->default_proxied === 'y'),
                IconColumn::make('active')->label('Active')->boolean()->getStateUsing(fn ($r) => $r->active === 'y'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->action(function (DnsProvider $record) {
                        $driver = $record->driver === 'cloudflare'
                            ? app(CloudflareDnsDriver::class)
                            : new LocalDatalogDnsDriver((string) $record->driver);
                        $res = $driver->verify($record);

                        Notification::make()
                            ->title($res['ok'] ? 'Provider Verified' : 'Verification Failed')
                            ->body($res['message'])
                            ->status($res['ok'] ? 'success' : 'danger')
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDnsProviders::route('/'),
            'create' => CreateDnsProvider::route('/create'),
            'edit' => EditDnsProvider::route('/{record}/edit'),
        ];
    }
}
