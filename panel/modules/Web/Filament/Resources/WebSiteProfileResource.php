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
            Section::make('Web Stack & Reverse Proxy Mode')
                ->columns(2)
                ->schema([
                    Select::make('web_domain_id')
                        ->label('Website')
                        ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->required(),
                    Select::make('web_stack')
                        ->label('Web Server Stack')
                        ->options([
                            'nginx_apache_proxy' => 'NGINX → Apache2 Reverse Proxy (HTTP/2+3 + .htaccess)',
                            'nginx' => 'NGINX + PHP-FPM (Direct)',
                            'apache2' => 'Apache2 + PHP-FPM (Direct)',
                            'app_proxy' => 'NGINX App Reverse Proxy (Node.js / Go / Python / Docker)',
                        ])
                        ->default('nginx_apache_proxy')
                        ->required(),
                    Select::make('certificate_id')
                        ->label('TLS Certificate (Certificates Module)')
                        ->options(fn () => Certificate::query()->where('bind_web', 'y')->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('docroot_subdir')
                        ->label('Custom Docroot Subdirectory')
                        ->placeholder('public')
                        ->helperText('Optional subfolder inside /web (e.g. "public" for Laravel / Symfony).')
                        ->maxLength(128),
                ]),
            Section::make('Proxy Backend & Performance')
                ->columns(3)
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
                    TextInput::make('upstream_url')
                        ->label('App Proxy Upstream URL (for app_proxy)')
                        ->placeholder('http://127.0.0.1:3000')
                        ->columnSpan(2),
                    Toggle::make('websocket_enabled')
                        ->label('WebSocket Upgrade')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('http2_enabled')
                        ->label('HTTP/2')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('http3_quic_enabled')
                        ->label('HTTP/3 (QUIC · UDP 443)')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('static_cache_enabled')
                        ->label('NGINX Static Asset Cache')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('hsts_enabled')
                        ->label('HSTS')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('security_headers_enabled')
                        ->label('Security Headers')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('force_http1')
                        ->label('Force HTTP/1.1 (Safari 421 Fix)')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                ]),
            Section::make('WAF (ModSecurity + OWASP CRS), Ports, PHP-FPM Slowlog & security.txt')
                ->columns(3)
                ->collapsed()
                ->schema([
                    Toggle::make('modsecurity_enabled')
                        ->label(\App\Support\RivoLang::label('ModSecurity WAF aktivieren', 'Enable ModSecurity WAF'))
                        ->helperText(fn () => self::modSecurityHelperText())
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('modsecurity_crs_enabled')
                        ->label(\App\Support\RivoLang::label('OWASP Core Rule Set (CRS)', 'OWASP Core Rule Set (CRS)'))
                        ->helperText(fn () => self::modSecurityCrsHelperText())
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    TextInput::make('apache_http_port')
                        ->label('Apache2 HTTP Port')
                        ->numeric()
                        ->default(80),
                    TextInput::make('apache_https_port')
                        ->label('Apache2 HTTPS Port')
                        ->numeric()
                        ->default(443),
                    Toggle::make('fpm_slowlog_enabled')
                        ->label('PHP-FPM Slow Request Log')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    TextInput::make('fpm_slowlog_timeout')
                        ->label('Slowlog Timeout')
                        ->placeholder('5s')
                        ->default('5s'),
                    Toggle::make('external_stats_dir')
                        ->label('Move /stats Outside /web')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('external_error_dir')
                        ->label('Move /error Outside /web')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('security_txt_enabled')
                        ->label('Serve /.well-known/security.txt (RFC 9116)')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Textarea::make('security_txt_content')
                        ->label('security.txt Content')
                        ->placeholder("Contact: mailto:security@example.com\nPreferred-Languages: en, de")
                        ->rows(4)
                        ->columnSpanFull(),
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
                IconColumn::make('http3_quic_enabled')->label('HTTP/3')->boolean()->getStateUsing(fn ($r) => $r->http3_quic_enabled === 'y'),
                IconColumn::make('static_cache_enabled')->label('Static Cache')->boolean()->getStateUsing(fn ($r) => $r->static_cache_enabled === 'y'),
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
