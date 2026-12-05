<?php

namespace RivoCP\Dns\Filament\Resources;

use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Drivers\LocalDatalogDnsDriver;
use RivoCP\Dns\Filament\Resources\Pages\CreateDnsProvider;
use RivoCP\Dns\Filament\Resources\Pages\EditDnsProvider;
use RivoCP\Dns\Filament\Resources\Pages\ListDnsProviders;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Support\CloudflareTokenLinkGenerator;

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
        return \App\Support\RivoLang::label('DNS-Anbieter', 'DNS Provider');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('DNS-Anbieter', 'DNS Providers');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('DNS-Anbieter (Cloudflare / BIND9)', 'DNS Providers (Cloudflare / BIND9)');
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
                        ->live()
                        ->required(),
                    TextInput::make('plain_api_token')
                        ->label('API Token (encrypted at rest)')
                        ->password()
                        ->revealable()
                        ->helperText('For Cloudflare: scoped Zone:Read + DNS:Edit token. Leave blank on edit to keep existing token.'),
                    TextInput::make('account_id')
                        ->label('Account ID (optional)')
                        ->live(onBlur: true)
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
            Section::make(RivoLang::label('Cloudflare API-Token Rechte-Generator', 'Cloudflare API Token Permission Generator'))
                ->description(RivoLang::label(
                    'Wähle die benötigten Rechte aus und öffne das vorausgefüllte Cloudflare-Formular mit einem Klick.',
                    'Select the required permissions and open the pre-filled Cloudflare API Token creation page in one click.'
                ))
                ->visible(fn (Get $get): bool => ($get('driver') ?? 'cloudflare') === 'cloudflare')
                ->columns(2)
                ->schema([
                    TextInput::make('cf_token_name')
                        ->label(RivoLang::label('Token-Name bei Cloudflare', 'Cloudflare Token Name'))
                        ->default('RivoCP DNS')
                        ->live(onBlur: true)
                        ->dehydrated(false),
                    Select::make('cf_zone_scope')
                        ->label(RivoLang::label('Zonen-Bereich', 'Zone Scope'))
                        ->options([
                            'all' => RivoLang::label('Alle Zonen (Empfohlen für Multi-Domain)', 'All zones (Recommended for multi-domain)'),
                            'specific' => RivoLang::label('Einzelne Zonen (bei Cloudflare auswählen)', 'Specific zones (pick in Cloudflare)'),
                        ])
                        ->default('all')
                        ->live()
                        ->dehydrated(false),
                    CheckboxList::make('cf_permissions')
                        ->label(RivoLang::label('Benötigte API-Berechtigungen', 'Required API Permissions'))
                        ->options(fn () => CloudflareTokenLinkGenerator::optionsForLocale())
                        ->default(CloudflareTokenLinkGenerator::defaultSelection())
                        ->live()
                        ->dehydrated(false)
                        ->columnSpanFull(),
                    Placeholder::make('cf_token_deep_link')
                        ->label(RivoLang::label('Direktlink zu Cloudflare (vorausgefüllt)', 'Direct Link to Cloudflare (pre-filled)'))
                        ->columnSpanFull()
                        ->content(function (Get $get): HtmlString {
                            $selected = (array) ($get('cf_permissions') ?: CloudflareTokenLinkGenerator::defaultSelection());
                            $tokenName = (string) ($get('cf_token_name') ?: 'RivoCP DNS');
                            $accountId = (string) ($get('account_id') ?: '*');
                            $zoneScope = (string) ($get('cf_zone_scope') ?: 'all');

                            $url = CloudflareTokenLinkGenerator::buildUrl($selected, $tokenName, $accountId, $zoneScope);
                            $escapedUrl = e($url);
                            $baseUrl = e(CloudflareTokenLinkGenerator::DASHBOARD_BASE_URL);
                            $btnLabel = e(RivoLang::label('API-Token jetzt bei Cloudflare erstellen ↗', 'Create API Token at Cloudflare ↗'));
                            $manageLabel = e(RivoLang::label('Cloudflare Token-Übersicht öffnen ↗', 'Open Cloudflare Token Overview ↗'));
                            $hint = e(RivoLang::label(
                                '1. Button klicken → 2. Bei Cloudflare auf „Continue to summary“ & „Create Token“ klicken → 3. Token oben im Feld „API Token“ einfügen und speichern.',
                                '1. Click button → 2. Click "Continue to summary" & "Create Token" in Cloudflare → 3. Paste token into the "API Token" field above and save.'
                            ));

                            return new HtmlString(
                                '<div class="space-y-3">'
                                . '<div class="flex flex-wrap items-center gap-3">'
                                . '<a href="' . $escapedUrl . '" target="_blank" rel="noopener noreferrer" '
                                . 'class="inline-flex items-center gap-2 rounded-lg bg-amber-500 hover:bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition">'
                                . $btnLabel
                                . '</a>'
                                . '<a href="' . $baseUrl . '" target="_blank" rel="noopener noreferrer" '
                                . 'class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-white/15 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-white/5 transition">'
                                . $manageLabel
                                . '</a>'
                                . '</div>'
                                . '<p class="text-xs text-gray-500 dark:text-gray-400">' . $hint . '</p>'
                                . '<div class="rounded-lg bg-gray-100 dark:bg-gray-900/80 border border-gray-200 dark:border-white/10 p-2.5 font-mono text-[11px] break-all text-gray-600 dark:text-gray-300">'
                                . $escapedUrl
                                . '</div>'
                                . '</div>'
                            );
                        }),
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
