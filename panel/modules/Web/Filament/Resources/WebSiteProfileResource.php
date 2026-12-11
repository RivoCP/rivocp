<?php

namespace RivoCP\Web\Filament\Resources;

use App\Models\WebDomain;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Web\Filament\Resources\Pages\CreateWebSiteProfile;
use RivoCP\Web\Filament\Resources\Pages\EditWebSiteProfile;
use RivoCP\Web\Filament\Resources\Pages\ListWebSiteProfiles;
use RivoCP\Web\Models\WebSiteProfile;
use RivoCP\Web\Services\WebVhostConfigGenerator;

class WebSiteProfileResource extends Resource
{
    protected static ?string $model = WebSiteProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Website-Profil', 'Website Profile');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Website-Profile', 'Website Profiles');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Web-Stack & Reverse-Proxy', 'Web Stack & Reverse Proxy');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Basis-Konfiguration (Zero-Config)', 'Basic Configuration (Zero-Config)'))
                ->description(\App\Support\RivoLang::label(
                    'Wähle Website und Webserver-Modus — HTTP/2, HTTP/3 QUIC, HSTS, Security-Header und NGINX-Cache sind bereits optimal vorkonfiguriert.',
                    'Choose website and web server mode — HTTP/2, HTTP/3 QUIC, HSTS, security headers and NGINX caching are preconfigured out of the box.'
                ))
                ->columns(2)
                ->schema([
                    Select::make('web_domain_id')
                        ->label('Website')
                        ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->required(),
                    Select::make('web_stack')
                        ->label(\App\Support\RivoLang::label('Webserver-Stack', 'Web Server Stack'))
                        ->options([
                            'nginx_apache_proxy' => 'NGINX → Apache2 Reverse Proxy (HTTP/2+3 + .htaccess — Empfohlen)',
                            'nginx' => 'NGINX + PHP-FPM (Direkt)',
                            'apache2' => 'Apache2 + PHP-FPM (Direkt)',
                            'app_proxy' => 'NGINX App Reverse Proxy (Node.js / Go / Python / Docker)',
                        ])
                        ->default('nginx_apache_proxy')
                        ->live()
                        ->required(),
                    TextInput::make('upstream_url')
                        ->label(\App\Support\RivoLang::label('App-Proxy Ziel-URL', 'App Proxy Upstream URL'))
                        ->placeholder('http://127.0.0.1:3000')
                        ->visible(fn ($get): bool => $get('web_stack') === 'app_proxy'),
                    Toggle::make('websocket_enabled')
                        ->label('WebSocket Upgrade')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->visible(fn ($get): bool => $get('web_stack') === 'app_proxy'),
                    Select::make('certificate_id')
                        ->label(\App\Support\RivoLang::label('TLS-Zertifikat (optional)', 'TLS Certificate (optional)'))
                        ->options(fn () => Certificate::query()->where('bind_web', 'y')->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('docroot_subdir')
                        ->label(\App\Support\RivoLang::label('Docroot-Unterverzeichnis (optional)', 'Custom Docroot Subdirectory (optional)'))
                        ->placeholder('public')
                        ->helperText(\App\Support\RivoLang::label('Optionaler Unterordner in /web (z. B. "public" für Laravel / Symfony).', 'Optional subfolder inside /web (e.g. "public" for Laravel / Symfony).'))
                        ->maxLength(128),
                ]),
            Section::make(\App\Support\RivoLang::label('Proxy, Cache & Performance (Erweitert)', 'Proxy, Cache & Performance (Advanced)'))
                ->description(\App\Support\RivoLang::label(
                    'Alle Standardwerte laufen sofort produktiv — nur anpassen, wenn individuelle Proxy-/Cache-Regeln benötigt werden.',
                    'All defaults work out of the box — adjust only when custom proxy or caching rules are needed.'
                ))
                ->columns(3)
                ->collapsed()
                ->schema([
                    TextInput::make('apache_backend_host')
                        ->label('Apache2 Backend Host')
                        ->default('127.0.0.1'),
                    TextInput::make('apache_backend_port')
                        ->label('Apache2 Backend Port')
                        ->numeric()
                        ->default(8088),
                    TextInput::make('static_cache_ttl')
                        ->label('Static Asset Cache TTL')
                        ->default('30d'),
                    Toggle::make('http2_enabled')
                        ->label('HTTP/2')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('http3_quic_enabled')
                        ->label('HTTP/3 (QUIC · UDP 443)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('static_cache_enabled')
                        ->label('NGINX Static Asset Cache')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('hsts_enabled')
                        ->label('HSTS')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('security_headers_enabled')
                        ->label('Security-Header')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('force_http1')
                        ->label('Force HTTP/1.1 (Safari 421 Fix)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                ]),
            Section::make('Web Application Firewall (ModSecurity & OWASP CRS)')
                ->columns(2)
                ->collapsed()
                ->schema([
                    Toggle::make('modsecurity_enabled')
                        ->label(\App\Support\RivoLang::label('ModSecurity WAF aktivieren', 'Enable ModSecurity WAF'))
                        ->helperText(fn () => self::modSecurityHelperText())
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('modsecurity_crs_enabled')
                        ->label('OWASP Core Rule Set (CRS)')
                        ->helperText(fn () => self::modSecurityCrsHelperText())
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                ]),
            Section::make(\App\Support\RivoLang::label('Erweiterte Webserver-Optionen (Ports, Slowlog & Verzeichnisse)', 'Advanced Webserver Options (Ports, Slowlog & Directories)'))
                ->columns(3)
                ->collapsed()
                ->schema([
                    TextInput::make('apache_http_port')
                        ->label('Apache2 HTTP Port')
                        ->numeric()
                        ->default(80),
                    TextInput::make('apache_https_port')
                        ->label('Apache2 HTTPS Port')
                        ->numeric()
                        ->default(443),
                    TextInput::make('fpm_slowlog_timeout')
                        ->label('PHP-FPM Slowlog Timeout')
                        ->placeholder('5s')
                        ->default('5s'),
                    Toggle::make('fpm_slowlog_enabled')
                        ->label('PHP-FPM Slow Request Log')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('external_stats_dir')
                        ->label(\App\Support\RivoLang::label('/stats außerhalb von /web', 'Move /stats Outside /web'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('external_error_dir')
                        ->label(\App\Support\RivoLang::label('/error außerhalb von /web', 'Move /error Outside /web'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                ]),
            Section::make(\App\Support\RivoLang::label('Sicherheits-Kontakt (/.well-known/security.txt · RFC 9116)', 'Security Disclosure (/.well-known/security.txt · RFC 9116)'))
                ->columns(1)
                ->collapsed()
                ->schema([
                    Toggle::make('security_txt_enabled')
                        ->label(\App\Support\RivoLang::label('/.well-known/security.txt ausliefern (RFC 9116)', 'Serve /.well-known/security.txt (RFC 9116)'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->live()
                        ->default(false),
                    Textarea::make('security_txt_content')
                        ->label(\App\Support\RivoLang::label('Inhalt von security.txt', 'security.txt Content'))
                        ->placeholder("Contact: mailto:security@example.com\nPreferred-Languages: de, en")
                        ->rows(4)
                        ->visible(fn ($get): bool => (bool) $get('security_txt_enabled')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('webDomain.domain')->label('Website')->searchable()->sortable(),
                TextColumn::make('php_version')
                    ->label('PHP')
                    ->badge()
                    ->getStateUsing(function (WebSiteProfile $record): string {
                        $domain = $record->webDomain;
                        if (! $domain || $domain->php === 'no') {
                            return 'Disabled';
                        }

                        return (int) $domain->server_php_id === 0
                            ? 'System Default'
                            : ($domain->serverPhp?->name ?? ('PHP #' . $domain->server_php_id));
                    })
                    ->color(fn (string $state): string => $state === 'Disabled' ? 'gray' : 'success'),
                TextColumn::make('web_stack')->label('Stack')->badge()->color(fn (?string $s) => match ($s) {
                    'nginx_apache_proxy' => 'success',
                    'app_proxy' => 'info',
                    'nginx' => 'primary',
                    default => 'gray',
                }),
                TextColumn::make('docroot_subdir')->label('Subdir')->placeholder('/'),
                TextColumn::make('apache_backend_port')->label('Backend Port'),
                IconColumn::make('http3_quic_enabled')->label('HTTP/3')->boolean()->getStateUsing(fn ($record) => $record?->http3_quic_enabled === 'y'),
                IconColumn::make('static_cache_enabled')->label('Static Cache')->boolean()->getStateUsing(fn ($record) => $record?->static_cache_enabled === 'y'),
            ])
            ->recordActions([
                Action::make('preview_vhost')
                    ->label('Preview Vhost')
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->color('info')
                    ->modalHeading('Generated Vhost Configuration')
                    ->modalSubmitAction(false)
                    ->form(function (WebSiteProfile $record): array {
                        $domain = $record->webDomain;
                        if (! $domain) {
                            return [];
                        }
                        $generated = app(WebVhostConfigGenerator::class)->generate($domain, $record, $record->certificate);
                        $fields = [];
                        if (! empty($generated['nginx_config'])) {
                            $fields[] = Textarea::make('nginx_config')
                                ->label('NGINX Config (HTTP/2 + HTTP/3 QUIC)')
                                ->default($generated['nginx_config'])
                                ->rows(14)
                                ->disabled();
                        }
                        if (! empty($generated['apache_config'])) {
                            $fields[] = Textarea::make('apache_config')
                                ->label('Apache2 Backend Config')
                                ->default($generated['apache_config'])
                                ->rows(10)
                                ->disabled();
                        }

                        return $fields;
                    }),
                EditAction::make(),
            ]);
    }

    private static function modSecurityHelperText(): string
    {
        $apache = is_file('/usr/lib/apache2/modules/mod_security2.so') || is_dir('/etc/modsecurity');
        $nginx = is_file('/usr/lib/nginx/modules/ngx_http_modsecurity_module.so') || is_dir('/etc/nginx/modsec');

        if ($apache || $nginx) {
            $detected = implode(' + ', array_filter([$apache ? 'Apache2' : null, $nginx ? 'NGINX' : null]));

            return \App\Support\RivoLang::label(
                "Erkannt auf diesem Node: {$detected}.",
                "Detected on this node: {$detected}."
            );
        }

        return \App\Support\RivoLang::label(
            'Auf diesem lokalen Node nicht erkannt. Für NGINX/Apache2 installieren: apt install libapache2-mod-security2 libnginx-mod-http-modsecurity (Apache2 nutzt sicheres <IfModule>).',
            'Not detected on this local node. Install via: apt install libapache2-mod-security2 libnginx-mod-http-modsecurity (Apache2 uses safe <IfModule>).'
        );
    }

    private static function modSecurityCrsHelperText(): string
    {
        $crs = is_file('/etc/modsecurity/crs/crs-setup.conf')
            || is_dir('/usr/share/modsecurity-crs')
            || is_file('/etc/nginx/modsec/owasp-crs.conf');

        if ($crs) {
            return \App\Support\RivoLang::label(
                'OWASP Core Rule Set (CRS) erkannt.',
                'OWASP Core Rule Set (CRS) detected.'
            );
        }

        return \App\Support\RivoLang::label(
            'OWASP CRS nicht lokal erkannt (apt install modsecurity-crs).',
            'OWASP CRS not detected locally (apt install modsecurity-crs).'
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebSiteProfiles::route('/'),
            'create' => CreateWebSiteProfile::route('/create'),
            'edit' => EditWebSiteProfile::route('/{record}/edit'),
        ];
    }
}
