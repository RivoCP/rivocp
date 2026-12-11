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

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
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
            Section::make(\App\Support\RivoLang::label('DNS-Anbieter-Konfiguration', 'DNS Provider Configuration'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Provider Name')
                        ->placeholder('Cloudflare Production')
                        ->autocomplete('off')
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
                        ->autocomplete('new-password')
                        ->helperText('For Cloudflare: scoped Zone:Read + DNS:Edit token. Leave blank on edit to keep existing token.'),
                    TextInput::make('account_id')
                        ->label(\App\Support\RivoLang::label('Account-ID (optional)', 'Account ID (optional)'))
                        ->live(onBlur: true)
                        ->maxLength(128),
                    Toggle::make('default_proxied')
                        ->label('Proxy A/AAAA/CNAME through Cloudflare by default')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default('y'),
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
                            $btnLabel = e(RivoLang::label('API-Token jetzt bei Cloudflare erstellen', 'Create API Token at Cloudflare'));
                            $manageLabel = e(RivoLang::label('Cloudflare Token-Übersicht', 'Cloudflare Token Overview'));
                            $showUrlLabel = e(RivoLang::label('Generierte URL anzeigen', 'Show generated URL'));
                            $hint = e(RivoLang::label(
                                '1. Button klicken → 2. Bei Cloudflare sind alle gewählten Rechte bereits unter „Richtlinien“ eingetragen — direkt unten rechts auf „Weiter zur Zusammenfassung“ & „Token erstellen“ klicken → 3. Token oben im Feld „API Token“ einfügen und speichern.',
                                '1. Click button → 2. All selected permissions are already pre-filled under "Policies" in Cloudflare — click "Continue to summary" & "Create Token" → 3. Paste token into the "API Token" field above and save.'
                            ));
                            $arrowSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" /></svg>';

                            return new HtmlString(
                                '<div style="display:flex;flex-direction:column;gap:0.75rem;">'
                                . '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.75rem;">'
                                . '<a href="' . $escapedUrl . '" target="_blank" rel="noopener noreferrer" '
                                . 'style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:#f38020;color:#ffffff;padding:0.5rem 1rem;font-size:0.875rem;font-weight:600;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,0.08);">'
                                . $btnLabel . $arrowSvg
                                . '</a>'
                                . '<a href="' . $baseUrl . '" target="_blank" rel="noopener noreferrer" '
                                . 'class="fi-btn fi-size-sm fi-color-gray" '
                                . 'style="display:inline-flex;align-items:center;gap:0.375rem;border-radius:0.5rem;border:1px solid rgba(128,128,128,0.3);padding:0.45rem 0.85rem;font-size:0.8125rem;font-weight:500;text-decoration:none;">'
                                . $manageLabel . $arrowSvg
                                . '</a>'
                                . '</div>'
                                . '<p class="text-xs text-gray-500 dark:text-gray-400">' . $hint . '</p>'
                                . '<details style="font-size:0.75rem;">'
                                . '<summary class="cursor-pointer text-gray-500 dark:text-gray-400 hover:underline">' . $showUrlLabel . '</summary>'
                                . '<div class="mt-2 rounded-lg bg-gray-100 dark:bg-gray-900/80 border border-gray-200 dark:border-white/10 p-2.5 font-mono text-[11px] break-all text-gray-600 dark:text-gray-300">'
                                . $escapedUrl
                                . '</div>'
                                . '</details>'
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
                TextColumn::make('name')->label(\App\Support\RivoLang::label('Anbieter', 'Provider'))->searchable()->sortable(),
                TextColumn::make('driver')->label('Driver')->badge()->color(fn (?string $state) => match ($state) {
                    'cloudflare' => 'warning',
                    'powerdns' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('account_id')->label(\App\Support\RivoLang::label('Account-ID', 'Account ID'))->placeholder('-'),
                IconColumn::make('default_proxied')->label('CF Proxy')->boolean()->getStateUsing(fn ($record) => $record?->default_proxied === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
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

                        if ($res['ok'] && $record->active !== 'y') {
                            $record->active = 'y';
                            $record->save();
                        }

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
