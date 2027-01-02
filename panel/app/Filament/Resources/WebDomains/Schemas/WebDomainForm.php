<?php

namespace App\Filament\Resources\WebDomains\Schemas;

use App\Filament\Resources\WebDomains\Pages\EditWebDomain;
use App\Filament\Resources\WebDomains\RelationManagers\DatabasesRelationManager;
use App\Filament\Resources\WebDomains\RelationManagers\FtpUsersRelationManager;
use App\Livewire\BackgroundWorkersManager;
use App\Livewire\GitDeployTargetManager;
use App\Livewire\WebDomainAppInstaller;
use App\Livewire\WebDomainStagingManager;
use App\Livewire\WebsiteAppsManager;
use App\Livewire\WebTerminalPanel;
use RivoCP\AppInstaller\Services\AppCatalog;
use App\Livewire\WebsiteBackupsManager;
use App\Livewire\WebsiteDnsManager;
use App\Livewire\WebsiteLogsManager;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\ServerPhp;
use App\Support\RivoLang;
use Illuminate\Support\Facades\Schema as DbSchema;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class WebDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        $sysPhp = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

        return $schema->components([
            Tabs::make('Website')
                ->vertical()
                ->columnSpanFull()
                ->extraAttributes(['class' => 'rivo-website-tabs'])
                ->tabs([
                    Tab::make(RivoLang::label('Domain', 'Domain'))
                        ->icon(Heroicon::OutlinedGlobeAlt)
                        ->schema([
                            Section::make(RivoLang::label('Domain & Zuordnung', 'Domain & Assignment'))
                                ->description(RivoLang::label('Server, Hauptdomain, Typ und automatische Subdomain-Regeln.', 'Server, primary domain, type, and automatic subdomain rules.'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('server_id')
                                        ->label('Server')
                                        ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('web'))
                                        ->default(1)
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set): void {
                                            $set('server_php_id', 0);
                                        })
                                        ->required(),
                                    TextInput::make('domain')
                                        ->label('Domain')
                                        ->placeholder('example.com')
                                        ->required()
                                        ->maxLength(255),
                                    Select::make('type')
                                        ->label(RivoLang::label('Website-Typ', 'Website Type'))
                                        ->options([
                                            'vhost' => 'Website (vhost)',
                                            'proxy' => RivoLang::label('Reverse Proxy (NGINX → Ziel-URL / Port)', 'Reverse Proxy (NGINX → Target URL / Port)'),
                                            'redirect' => RivoLang::label('Weiterleitung (301 / 302 Redirect)', 'Redirect (301 / 302)'),
                                            'vhostsubdomain' => 'Vhost Subdomain',
                                            'vhostalias' => 'Vhost Alias',
                                            'alias' => 'Alias Domain',
                                            'subdomain' => 'Subdomain',
                                        ])
                                        ->default('vhost')
                                        ->live(),
                                    TextInput::make('proxy_target_url')
                                        ->label(RivoLang::label('Reverse-Proxy Ziel-URL', 'Reverse Proxy Target URL'))
                                        ->placeholder('http://127.0.0.1:3000')
                                        ->visible(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'proxy')
                                        ->required(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'proxy')
                                        ->rule('regex:/^https?:\/\/[^\s]+$/i')
                                        ->helperText(RivoLang::label(
                                            'Funktioniert im NGINX- und Hybrid-Modus direkt über das NGINX-Frontend (inkl. WebSockets, HTTP/2 & HTTP/3 — Apache2 wird übersprungen).',
                                            'Works in both NGINX and Hybrid mode directly via the NGINX frontend (including WebSockets, HTTP/2 & HTTP/3 — Apache2 is bypassed).'
                                        ))
                                        ->columnSpanFull(),
                                    TextInput::make('quick_redirect_target')
                                        ->label(RivoLang::label('Weiterleitungs-Ziel (URL / Domain)', 'Redirect Target (URL / Domain)'))
                                        ->placeholder('https://ziel-domain.de')
                                        ->visible(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'redirect')
                                        ->required(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'redirect'),
                                    Select::make('quick_redirect_code')
                                        ->label(RivoLang::label('Weiterleitungs-Typ', 'Redirect Type'))
                                        ->options([
                                            'R=301' => RivoLang::label('301 Permanent Redirect (Empfohlen / SEO)', '301 Permanent Redirect (Recommended / SEO)'),
                                            'R' => RivoLang::label('302 Temporärer Redirect', '302 Temporary Redirect'),
                                        ])
                                        ->default('R=301')
                                        ->visible(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'redirect')
                                        ->required(fn (Get $get): bool => (string) ($get('type') ?? 'vhost') === 'redirect'),
                                    Select::make('parent_domain_id')
                                        ->label(RivoLang::label('Ziel-Website (Parent Domain)', 'Target Website (Parent Domain)'))
                                        ->options(fn () => \App\Models\WebDomain::query()
                                            ->where('type', 'vhost')
                                            ->orderBy('domain')
                                            ->pluck('domain', 'domain_id')
                                            ->all())
                                        ->searchable()
                                        ->visible(fn (Get $get): bool => in_array((string) ($get('type') ?? 'vhost'), ['alias', 'vhostalias', 'subdomain', 'vhostsubdomain'], true))
                                        ->required(fn (Get $get): bool => in_array((string) ($get('type') ?? 'vhost'), ['alias', 'vhostalias', 'subdomain', 'vhostsubdomain'], true)),
                                    Select::make('subdomain')
                                        ->label('Auto-Subdomain')
                                        ->options([
                                            'none' => RivoLang::label('Keine', 'None'),
                                            'www' => 'www.',
                                            '*' => '*. (Wildcard)',
                                        ])
                                        ->default('www'),
                                ]),
                            Section::make(RivoLang::label('Ressourcen & Status', 'Resources & Status'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    TextInput::make('hd_quota')
                                        ->label(RivoLang::label('Speicher-Quota (MB)', 'Disk Quota (MB)'))
                                        ->helperText(RivoLang::label('-1 = Unbegrenzt', '-1 = Unlimited'))
                                        ->numeric()
                                        ->default(-1),
                                    TextInput::make('traffic_quota')
                                        ->label(RivoLang::label('Traffic-Quota (MB)', 'Traffic Quota (MB)'))
                                        ->helperText(RivoLang::label('-1 = Unbegrenzt', '-1 = Unlimited'))
                                        ->numeric()
                                        ->default(-1),
                                    Toggle::make('active')
                                        ->label(RivoLang::label('Website aktiv', 'Website active'))
                                        ->helperText(RivoLang::label('Deaktivierte Websites werden im Webserver pausiert.', 'Inactive websites are paused in the web server.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true)
                                        ->columnSpanFull(),
                                ]),
                            Section::make(RivoLang::label('Schnell-Provisionierung', 'Quick Provisioning'))
                                ->description(RivoLang::label('Optionale Dienste direkt beim Anlegen automatisch mit einrichten.', 'Optionally provision related services automatically on creation.'))
                                ->compact()
                                ->columns(1)
                                ->visibleOn('create')
                                ->schema([
                                    Toggle::make('enable_auto_ssl')
                                        ->label(RivoLang::label("Let's Encrypt SSL & HTTPS-Redirect aktivieren", "Enable Let's Encrypt SSL & HTTPS Redirect"))
                                        ->helperText(RivoLang::label(
                                            "Aktiviert SSL, Let's Encrypt und automatische HTTP→HTTPS-Weiterleitung direkt beim Erstellen.",
                                            "Enables SSL, Let's Encrypt, and automatic HTTP→HTTPS redirect right on creation."
                                        ))
                                        ->default(true)
                                        ->live()
                                        ->afterStateUpdated(function (?bool $state, Set $set): void {
                                            $set('ssl', (bool) $state);
                                            $set('ssl_letsencrypt', (bool) $state);
                                            $set('rewrite_to_https', (bool) $state);
                                        }),
                                    Toggle::make('create_database')
                                        ->label(RivoLang::label('Datenbank automatisch mit anlegen (MariaDB)', 'Automatically create Database (MariaDB)'))
                                        ->helperText(RivoLang::label(
                                            'Legt automatisch eine passende MariaDB-Datenbank inkl. Benutzer & sicherem Passwort für diese Website an.',
                                            'Automatically provisions a matching MariaDB database with user & random password for this website.'
                                        ))
                                        ->default(false),
                                    Toggle::make('create_mail_domain')
                                        ->label(RivoLang::label('E-Mail-Domain automatisch mit anlegen', 'Automatically create Mail Domain'))
                                        ->helperText(RivoLang::label(
                                            'Legt nach dem Erstellen der Website direkt die passende E-Mail-Domain (inkl. 2048-Bit DKIM) an.',
                                            'Automatically provisions a matching Mail Domain (with 2048-bit DKIM) for this domain.'
                                        ))
                                        ->default(false)
                                        ->live(),
                                    Select::make('mail_server_id')
                                        ->label(RivoLang::label('Mail-Server für E-Mail-Domain', 'Mail Server for Mail Domain'))
                                        ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                                        ->default(function () {
                                            $options = app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail');
                                            $firstKey = array_key_first($options);

                                            return $firstKey !== null ? (int) $firstKey : 1;
                                        })
                                        ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_mail_domain')),
                                ]),
                        ]),

                    Tab::make('PHP')
                        ->icon(Heroicon::OutlinedCodeBracket)
                        ->schema([
                            Section::make(RivoLang::label('PHP-Laufzeit & Website-Einstellungen', 'PHP Runtime & Site Settings'))
                                ->description(RivoLang::label('PHP-Modus, Version, PHP-FPM Prozess-Manager und individuelle php.ini-Direktiven für diese Website.', 'PHP mode, version, PHP-FPM process manager, and custom php.ini directives for this website.'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('php')
                                        ->label(RivoLang::label('PHP-Modus', 'PHP Mode'))
                                        ->options([
                                            'php-fpm' => 'PHP-FPM',
                                            'no' => RivoLang::label('Deaktiviert (Statisch)', 'Disabled (Static)'),
                                        ])
                                        ->default('php-fpm')
                                        ->live(),
                                    Select::make('server_php_id')
                                        ->label('PHP-Version')
                                        ->options(function (Get $get) use ($sysPhp): array {
                                            $serverId = (int) ($get('server_id') ?: 1);
                                            $versions = ServerPhp::query()
                                                ->where('active', 'y')
                                                ->where('server_id', $serverId)
                                                ->orderBy('sortprio')
                                                ->orderBy('name')
                                                ->pluck('name', 'server_php_id')
                                                ->all();

                                            return [0 => RivoLang::label("System-Standard (PHP {$sysPhp})", "System Default (PHP {$sysPhp})")] + $versions;
                                        })
                                        ->default(0)
                                        ->visible(fn (Get $get): bool => ($get('php') ?? 'php-fpm') !== 'no'),
                                    Select::make('pm')
                                        ->label(RivoLang::label('PHP-FPM Prozess-Manager', 'PHP-FPM Process Manager'))
                                        ->options([
                                            'ondemand' => 'ondemand (Empfohlen / RAM-sparend)',
                                            'dynamic' => 'dynamic',
                                            'static' => 'static (High-Traffic)',
                                        ])
                                        ->default('ondemand')
                                        ->visible(fn (Get $get): bool => ($get('php') ?? 'php-fpm') !== 'no' && DbSchema::hasColumn('web_domain', 'pm')),
                                    TextInput::make('pm_max_children')
                                        ->label('pm.max_children')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(200)
                                        ->default(10)
                                        ->visible(fn (Get $get): bool => ($get('php') ?? 'php-fpm') !== 'no' && DbSchema::hasColumn('web_domain', 'pm_max_children')),
                                    TextInput::make('php_open_basedir')
                                        ->label('open_basedir')
                                        ->placeholder('/var/www/clients/.../web:/tmp')
                                        ->columnSpanFull()
                                        ->visible(fn (Get $get): bool => ($get('php') ?? 'php-fpm') !== 'no' && DbSchema::hasColumn('web_domain', 'php_open_basedir')),
                                    Textarea::make('custom_php_ini')
                                        ->label(RivoLang::label('Eigene php.ini-Direktiven (nur diese Website)', 'Custom php.ini Directives (this site only)'))
                                        ->rows(5)
                                        ->placeholder("memory_limit = 512M\nupload_max_filesize = 128M\npost_max_size = 128M\nmax_execution_time = 300")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->columnSpanFull()
                                        ->visible(fn (Get $get): bool => ($get('php') ?? 'php-fpm') !== 'no' && DbSchema::hasColumn('web_domain', 'custom_php_ini')),
                                ]),
                            Section::make(RivoLang::label('PHP-Extensions & Server php.ini (Live-Status)', 'PHP Extensions & Server php.ini (Live Status)'))
                                ->description(RivoLang::label('Zeigt live alle bereits installierten PHP-Module und ermöglicht die 1-Klick-Installation weiterer Extensions.', 'Shows all currently installed PHP modules live and lets you install additional extensions in 1 click.'))
                                ->compact()
                                ->visible(fn ($record, Get $get): bool => $record !== null && (bool) auth()->user()?->isAdmin() && ($get('php') ?? 'php-fpm') !== 'no')
                                ->schema([
                                    Livewire::make(\App\Livewire\ServerPhpManager::class, function ($record) use ($sysPhp): array {
                                        $ver = $sysPhp;
                                        if ($record && (int) ($record->server_php_id ?? 0) > 0) {
                                            $name = (string) ($record->serverPhp?->name ?? '');
                                            if (preg_match('/(\d+\.\d+)/', $name, $m)) {
                                                $ver = $m[1];
                                            }
                                        }

                                        return [
                                            'serverId' => (int) ($record?->server_id ?: 1),
                                            'initialVersion' => $ver,
                                        ];
                                    })->key('website-php-extensions-manager'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('SSL & Sicherheit', 'SSL & Security'))
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->schema([
                            Section::make(RivoLang::label('Live-Statusleuchten (Echtzeit-Prüfung)', 'Live Status Lights (Real-Time Check)'))
                                ->description(RivoLang::label('Grün = live erreichbar & aktiv · Gelb = konfiguriert, aber live nicht erkannt (ggf. noch in Provisionierung) · Grau = deaktiviert. Klicke oben auf „Status prüfen“ zum Aktualisieren.', 'Green = live & active · Amber = configured but not detected live yet · Gray = disabled. Click "Refresh Status" above to re-probe.'))
                                ->compact()
                                ->visible(fn ($record): bool => $record !== null)
                                ->schema([
                                    Placeholder::make('ssl_live_lights')
                                        ->hiddenLabel()
                                        ->content(fn ($record): \Illuminate\Support\HtmlString => \App\Support\WebDomainStatusInspector::renderLiveFeatureLightsHtml($record)),
                                ]),
                            Section::make(RivoLang::label('TLS-Verschlüsselung & Zertifikate', 'TLS Encryption & Certificates'))
                                ->description(RivoLang::label('Steuert HTTPS, automatische Let\'s-Encrypt-Zertifikate und Protokoll-Upgrades.', 'Controls HTTPS, automatic Let\'s Encrypt certificates, and protocol upgrades.'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Toggle::make('ssl')
                                        ->label(RivoLang::label('SSL / TLS aktiviert', 'SSL / TLS enabled'))
                                        ->helperText(RivoLang::label('Aktiviert HTTPS auf Port 443 für diese Domain.', 'Enables HTTPS on port 443 for this domain.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                    Toggle::make('ssl_letsencrypt')
                                        ->label("Let's Encrypt Auto-SSL")
                                        ->helperText(fn (Get $get): string => (string) ($get('profile_stack_mode') ?? '') === 'caddy'
                                            ? RivoLang::label('Wird im Caddy-Modus nativ über Caddy Auto-HTTPS verwaltet (externes acme.sh / Certbot ist deaktiviert).', 'Managed natively by Caddy Auto-HTTPS in Caddy mode (external acme.sh / Certbot is disabled).')
                                            : RivoLang::label('Bezieht und erneuert kostenlose TLS-Zertifikate automatisch.', 'Issues and renews free TLS certificates automatically.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                    Toggle::make('rewrite_to_https')
                                        ->label(RivoLang::label('HTTP → HTTPS erzwingen', 'Force HTTP → HTTPS Redirect'))
                                        ->helperText(RivoLang::label('Leitet unverschlüsselte Anfragen automatisch per 301 auf HTTPS um.', 'Automatically redirects HTTP requests to HTTPS via 301.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                    Toggle::make('enable_spdy')
                                        ->label('HTTP/2')
                                        ->helperText(RivoLang::label('Aktiviert HTTP/2 Multiplexing auf dem Webserver-Frontend.', 'Enables HTTP/2 multiplexing on the webserver frontend.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                    Toggle::make('profile_http3_quic')
                                        ->label('HTTP/3 (QUIC)')
                                        ->helperText(RivoLang::label('Aktiviert HTTP/3 über UDP 443 (erfordert TLS & Webserver mit HTTP/3-Modul).', 'Enables HTTP/3 over UDP 443 (requires TLS & webserver with HTTP/3 support).'))
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isHttp3Supported())
                                        ->default(false),
                                    Toggle::make('profile_hsts')
                                        ->label('HSTS (Strict-Transport-Security)')
                                        ->default(true),
                                    Toggle::make('profile_security_headers')
                                        ->label(RivoLang::label('Security-Header (XFO, XCTO, Referrer)', 'Security Headers (XFO, XCTO, Referrer)'))
                                        ->default(true),
                                    Toggle::make('profile_force_http11')
                                        ->label(RivoLang::label('HTTP/1.1 erzwingen (Safari 421 Fix)', 'Force HTTP/1.1 (Safari 421 Fix)'))
                                        ->default(false),
                                    Toggle::make('profile_modsecurity')
                                        ->label('ModSecurity WAF (OWASP CRS)')
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isModSecurityAvailable())
                                        ->default(false),
                                ]),
                            Section::make(RivoLang::label('1-Klick-Schutz (Hotlink, Rate-Limit, IP- & Bot-Blocker)', '1-Click Protection (Hotlink, Rate Limit, IP & Bot Blocker)'))
                                ->description(RivoLang::label(
                                    'Schützt Bilder/Medien vor fremder Einbettung, begrenzt Anfragen pro IP und blockiert Bad-Bots/AI-Scraper sowie unerwünschte IPs.',
                                    'Protects media against hotlinking, rate-limits requests per IP, and blocks bad bots/scrapers or unwanted IPs.'
                                ))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('hotlink_protection')
                                        ->label(RivoLang::label('Anti-Hotlink-Schutz', 'Hotlink Protection'))
                                        ->options(['n' => 'Deaktiviert', 'y' => 'Aktiviert (Bilder & Medien schützen)'])
                                        ->default('n')
                                        ->selectablePlaceholder(false)
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'hotlink_protection')),
                                    TextInput::make('hotlink_allowed_domains')
                                        ->label(RivoLang::label('Erlaubte Referer-Domains (kommagetrennt)', 'Allowed Referer Domains (comma-separated)'))
                                        ->placeholder('google.com, bing.com')
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'hotlink_allowed_domains')),
                                    TextInput::make('rate_limit_rps')
                                        ->label(RivoLang::label('HTTP Rate-Limit (Anfragen/Sek., 0 = aus)', 'HTTP Rate Limit (req/s, 0 = off)'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(10000)
                                        ->default(0)
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'rate_limit_rps')),
                                    TextInput::make('rate_limit_burst')
                                        ->label(RivoLang::label('Rate-Limit Burst (Puffer)', 'Rate Limit Burst'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(10000)
                                        ->default(20)
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'rate_limit_burst')),
                                    Toggle::make('block_bad_bots')
                                        ->label(RivoLang::label('Bad-Bots & AI-Scraper blockieren', 'Block Bad Bots & AI Scrapers'))
                                        ->helperText(RivoLang::label('Blockiert bekannte Scraper (GPTBot, Bytespider, CCBot, ClaudeBot, SemrushBot, AhrefsBot) mit HTTP 403.', 'Blocks known scrapers (GPTBot, Bytespider, CCBot, ClaudeBot, SemrushBot, AhrefsBot) with HTTP 403.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(false)
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'block_bad_bots')),
                                    Textarea::make('blocked_ips')
                                        ->label(RivoLang::label('Gesperrte IPs / CIDR-Bereiche', 'Blocked IPs / CIDR Ranges'))
                                        ->rows(2)
                                        ->placeholder("198.51.100.42\n203.0.113.0/24")
                                        ->helperText(RivoLang::label('Eine IP-Adresse oder CIDR pro Zeile (IPv4/IPv6).', 'One IP address or CIDR per line (IPv4/IPv6).'))
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'blocked_ips')),
                                ]),
                            Section::make(RivoLang::label('HTTP Basic Auth (Passwortschutz)', 'HTTP Basic Auth (Password Protection)'))
                                ->description(RivoLang::label(
                                    'Schützt die gesamte Domain oder einen bestimmten Pfad (z. B. /admin) direkt auf Webserver-Ebene mit Benutzername & Passwort.',
                                    'Protects the entire domain or a specific path (e.g. /admin) at the webserver level with username & password.'
                                ))
                                ->compact()
                                ->columns(2)
                                ->collapsible()
                                ->collapsed(fn ($record): bool => ($record?->basic_auth_enabled ?? 'n') !== 'y')
                                ->visible(fn (): bool => DbSchema::hasColumn('web_domain', 'basic_auth_enabled'))
                                ->schema([
                                    Toggle::make('basic_auth_enabled')
                                        ->label(RivoLang::label('Passwortschutz aktivieren', 'Enable Password Protection'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->live()
                                        ->default(false),
                                    TextInput::make('basic_auth_path')
                                        ->label(RivoLang::label('Geschützter Pfad', 'Protected Path'))
                                        ->placeholder('/')
                                        ->default('/')
                                        ->visible(fn (Get $get): bool => (bool) $get('basic_auth_enabled')),
                                    TextInput::make('basic_auth_user')
                                        ->label(RivoLang::label('Benutzername', 'Username'))
                                        ->placeholder('preview')
                                        ->maxLength(64)
                                        ->visible(fn (Get $get): bool => (bool) $get('basic_auth_enabled')),
                                    TextInput::make('basic_auth_hash')
                                        ->label(RivoLang::label('Neues Passwort (leer = unverändert)', 'New Password (blank = unchanged)'))
                                        ->password()
                                        ->revealable()
                                        ->dehydrated(fn ($state): bool => filled($state))
                                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? password_hash($state, PASSWORD_BCRYPT) : null)
                                        ->formatStateUsing(fn (): string => '')
                                        ->visible(fn (Get $get): bool => (bool) $get('basic_auth_enabled')),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Webserver & Routing', 'Webserver & Routing'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->schema([
                            Section::make(RivoLang::label('Routing, Weiterleitung & Statistik', 'Routing, Redirects & Statistics'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('profile_stack_mode')
                                        ->label(RivoLang::label('Routing-Modus', 'Routing Mode'))
                                        ->options(fn ($record): array => \App\Support\WebServerDetector::routingModeOptions(is_object($record) ? (string) ($record->profile_stack_mode ?? '') : null))
                                        ->default(fn (): string => \App\Support\WebServerDetector::isCaddyAvailable() && ! \App\Support\WebServerDetector::isNginxAvailable() ? 'caddy' : 'nginx_apache_proxy')
                                        ->selectablePlaceholder(false)
                                        ->live(),
                                    Select::make('vhost_profile')
                                        ->label(RivoLang::label('VHost-Profil (App-Optimierung)', 'VHost Profile (App Optimization)'))
                                        ->options(AppCatalog::vhostProfiles())
                                        ->default('default')
                                        ->selectablePlaceholder(false),
                                    TextInput::make('profile_backend_port')
                                        ->label(RivoLang::label('Backend App-Port (127.0.0.1)', 'Backend App Port (127.0.0.1)'))
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(65535)
                                        ->placeholder('3000')
                                        ->visible(fn (Get $get): bool => (string) ($get('profile_stack_mode') ?? 'nginx_apache_proxy') === 'app_proxy'),
                                    Toggle::make('profile_websocket')
                                        ->label(RivoLang::label('WebSocket-Upgrade (WS/WSS)', 'WebSocket Upgrade (WS/WSS)'))
                                        ->default(false)
                                        ->visible(fn (Get $get): bool => (string) ($get('profile_stack_mode') ?? 'nginx_apache_proxy') === 'app_proxy'),
                                    Select::make('redirect_type')
                                        ->label(RivoLang::label('Weiterleitung', 'Redirect Type'))
                                        ->options([
                                            '' => RivoLang::label('Keine Weiterleitung', 'No redirect'),
                                            'R=301,L' => '301 Permanent',
                                            'R' => '302 Temporary',
                                            'L' => 'Internal (L)',
                                            'R,L' => 'R,L',
                                            'no' => 'No flag',
                                        ])
                                        ->selectablePlaceholder(false)
                                        ->live()
                                        ->default(''),
                                    Select::make('stats_type')
                                        ->label(RivoLang::label('Web-Statistik', 'Webstats Program'))
                                        ->options(fn ($record): array => \App\Support\WebServerDetector::webStatsOptions(is_object($record) ? (string) ($record->stats_type ?? '') : null))
                                        ->default(fn (): string => array_key_first(\App\Support\WebServerDetector::webStatsOptions()) ?? '')
                                        ->selectablePlaceholder(false),
                                    TextInput::make('redirect_path')
                                        ->label(RivoLang::label('Ziel-URL / Pfad', 'Redirect Path / URL'))
                                        ->placeholder('https://ziel-domain.de/')
                                        ->columnSpanFull()
                                        ->visible(fn (Get $get): bool => trim((string) ($get('redirect_type') ?? '')) !== ''),
                                ]),
                            Section::make(RivoLang::label('Performance & Caching', 'Performance & Caching'))
                                ->headerActions([
                                    \Filament\Actions\Action::make('purgeFastCgiCache')
                                        ->label(RivoLang::label('Cache leeren', 'Purge Cache'))
                                        ->icon('heroicon-m-trash')
                                        ->color('warning')
                                        ->size('sm')
                                        ->visible(fn ($record): bool => $record !== null && \App\Support\WebServerDetector::isNginxAvailable())
                                        ->action(function ($record): void {
                                            if (! $record) {
                                                return;
                                            }
                                            app(\App\Services\DatalogService::class)->record(
                                                table: 'rivo_server_operations',
                                                action: 'i',
                                                primaryField: 'id',
                                                primaryId: (int) $record->domain_id,
                                                oldRecord: [],
                                                newRecord: [
                                                    'operation' => 'web_cache_purge',
                                                    'domain_id' => (int) $record->domain_id,
                                                    'domain' => (string) $record->domain,
                                                ],
                                                serverId: (int) ($record->server_id ?: 1),
                                            );
                                            \Filament\Notifications\Notification::make()
                                                ->title(RivoLang::label("FastCGI-Cache für {$record->domain} wird geleert", "Purging FastCGI cache for {$record->domain}"))
                                                ->success()
                                                ->send();
                                        }),
                                ])
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Toggle::make('profile_brotli')
                                        ->label(RivoLang::label('Brotli-Komprimierung', 'Brotli Compression'))
                                        ->default(true),
                                    Toggle::make('profile_static_cache')
                                        ->label(RivoLang::label('Static File Cache (NGINX)', 'Static File Cache (NGINX)'))
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isNginxAvailable())
                                        ->default(false),
                                    Toggle::make('fastcgi_cache')
                                        ->label(RivoLang::label('FastCGI Page-Cache (NGINX)', 'FastCGI Page Cache (NGINX)'))
                                        ->helperText(RivoLang::label('Cached PHP-Antworten direkt in NGINX für <15 ms Ladezeiten (ideal für WordPress & Shops).', 'Caches PHP responses directly in NGINX for <15 ms TTFB (ideal for WordPress & stores).'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->live()
                                        ->default(false)
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isNginxAvailable() && DbSchema::hasColumn('web_domain', 'fastcgi_cache')),
                                    TextInput::make('fastcgi_cache_ttl')
                                        ->label(RivoLang::label('Cache-Lebensdauer (Minuten)', 'Cache TTL (Minutes)'))
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(1440)
                                        ->default(60)
                                        ->visible(fn (Get $get): bool => \App\Support\WebServerDetector::isNginxAvailable() && (bool) $get('fastcgi_cache')),
                                    TextInput::make('fastcgi_cache_exclude')
                                        ->label(RivoLang::label('Cache-Ausschlüsse (Pfade, |-getrennt)', 'Cache Bypass Paths (|-separated)'))
                                        ->placeholder('/wp-admin|/wp-login.php|/cart|/checkout|/my-account')
                                        ->default('/wp-admin|/wp-login.php|/cart|/checkout|/my-account')
                                        ->columnSpanFull()
                                        ->visible(fn (Get $get): bool => \App\Support\WebServerDetector::isNginxAvailable() && (bool) $get('fastcgi_cache')),
                                ]),
                            Section::make(RivoLang::label('Benutzerdefinierte Webserver-Direktiven', 'Custom Web Server Directives'))
                                ->description(RivoLang::label('Eigene Direktiven-Snippets werden direkt in den VHost dieser Domain eingebunden. Es werden nur installierte Webserver angezeigt.', 'Custom directive snippets are merged directly into this domain\'s vhost. Only installed webservers are shown.'))
                                ->compact()
                                ->collapsible()
                                ->collapsed()
                                ->schema([
                                    Textarea::make('nginx_directives')
                                        ->label(RivoLang::label('NGINX-Direktiven', 'NGINX Directives'))
                                        ->rows(6)
                                        ->placeholder("# location /custom {\n#     proxy_pass http://127.0.0.1:4000;\n# }")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isNginxAvailable()),
                                    Textarea::make('apache_directives')
                                        ->label(RivoLang::label('Apache2-Direktiven', 'Apache2 Directives'))
                                        ->rows(6)
                                        ->placeholder("# <Directory /var/www/...>\n#     AllowOverride All\n# </Directory>")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isApacheAvailable()),
                                    Textarea::make('caddy_directives')
                                        ->label(RivoLang::label('Caddyfile-Direktiven', 'Caddyfile Directives'))
                                        ->rows(6)
                                        ->placeholder("# handle /api/* {\n#     reverse_proxy 127.0.0.1:4000\n# }")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isCaddyAvailable()),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('1-Klick Apps', '1-Click Apps'))
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('1-Klick App-Installer (14 Apps)', '1-Click Application Installer (14 Apps)'))
                                ->description(RivoLang::label('Installiert WordPress, Nextcloud, Laravel, TYPO3, Contao, Matomo, BookStack u. v. m. automatisch inkl. Datenbank & VHost-Profil.', 'Automatically deploys WordPress, Nextcloud, Laravel, TYPO3, Contao, Matomo, BookStack, and more with database & VHost profile.'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        WebDomainAppInstaller::class,
                                        fn ($record): array => ['webDomainId' => (int) ($record?->domain_id ?? 0)]
                                    )->key('web-domain-app-installer'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Datenbanken & FTP', 'Databases & FTP'))
                        ->icon(Heroicon::OutlinedCircleStack)
                        ->badge(fn ($record): ?int => $record ? ($record->databases()->count() + $record->ftpUsers()->count()) : null)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('Datenbanken', 'Databases'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        DatabasesRelationManager::class,
                                        fn ($record): array => [
                                            'ownerRecord' => $record,
                                            'pageClass' => EditWebDomain::class,
                                        ]
                                    )->key('web-domain-databases-rm'),
                                ]),
                            Section::make(RivoLang::label('FTP-Zugänge', 'FTP Accounts'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        FtpUsersRelationManager::class,
                                        fn ($record): array => [
                                            'ownerRecord' => $record,
                                            'pageClass' => EditWebDomain::class,
                                        ]
                                    )->key('web-domain-ftp-rm'),
                                ]),
                        ]),

                    Tab::make('DNS')
                        ->icon(Heroicon::OutlinedServer)
                        ->badge(function ($record): ?int {
                            if (! $record || ! DbSchema::hasTable('dns_soa') || ! DbSchema::hasTable('dns_rr')) {
                                return null;
                            }
                            $domain = strtolower(rtrim(trim((string) ($record->domain ?? '')), '.'));
                            if ($domain === '') {
                                return null;
                            }
                            $zoneId = DnsZone::withoutGlobalScopes()->where('origin', $domain . '.')->value('id');
                            if (! $zoneId) {
                                return 0;
                            }

                            return DnsRecord::withoutGlobalScopes()->where('zone', $zoneId)->count();
                        })
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                WebsiteDnsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('web-domain-dns-manager'),
                        ]),

                    Tab::make(RivoLang::label('Deploy & Staging', 'Deploy & Staging'))
                        ->icon(Heroicon::OutlinedCodeBracketSquare)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('Git Auto-Deploy', 'Git Auto-Deploy'))
                                ->description(RivoLang::label('Automatisches Deployment bei jedem Git-Push über GitHub-Webhook oder SSH Deploy Key.', 'Automatic deployment on every Git push via GitHub webhook or SSH deploy key.'))
                                ->compact()
                                ->visible(fn ($record): bool => $record !== null && app(\App\Services\ModuleRegistry::class)->isEnabled('github'))
                                ->schema([
                                    Livewire::make(
                                        GitDeployTargetManager::class,
                                        fn ($record): array => [
                                            'targetType' => 'website',
                                            'targetId' => (int) ($record?->domain_id ?? 0),
                                            'targetLabel' => (string) ($record?->domain ?? ''),
                                            'serverId' => (int) ($record?->server_id ?? 1),
                                        ]
                                    )->key('web-domain-git-deploy-manager'),
                                ]),
                            Section::make(RivoLang::label('1-Klick Staging', '1-Click Staging'))
                                ->description(RivoLang::label('Erstellt eine isolierte Test-Kopie (Subdomain + Dateien) mit 1-Klick-Sync zwischen Live und Staging.', 'Creates an isolated test copy (subdomain + files) with 1-click sync between live and staging.'))
                                ->compact()
                                ->visible(fn ($record): bool => $record !== null && ($record->routing_mode ?? 'standard') !== 'proxy')
                                ->schema([
                                    Livewire::make(
                                        WebDomainStagingManager::class,
                                        fn ($record): array => ['webDomainId' => (int) ($record?->domain_id ?? 0)]
                                    )->key('web-domain-staging-manager'),
                                ]),
                            Section::make(RivoLang::label('Hintergrund-Worker & Queues', 'Background Workers & Queues'))
                                ->description(RivoLang::label('Verwaltet dauerhafte Hintergrund-Prozesse (z. B. Laravel Queue, Horizon, Node-Daemons) als systemd-Dienst.', 'Manages long-running background processes (e.g. Laravel Queue, Horizon, Node daemons) as systemd services.'))
                                ->compact()
                                ->visible(fn ($record): bool => $record !== null && app(\App\Services\ModuleRegistry::class)->isEnabled('workers'))
                                ->schema([
                                    Livewire::make(
                                        BackgroundWorkersManager::class,
                                        fn ($record): array => [
                                            'serverId' => (int) ($record?->server_id ?? 1),
                                            'webDomainId' => (int) ($record?->domain_id ?? 0),
                                        ]
                                    )->key('web-domain-workers-manager'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Logs & Backups', 'Logs & Backups'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('Website-Logs', 'Website Logs'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        WebsiteLogsManager::class,
                                        fn ($record): array => ['record' => $record]
                                    )->key('web-domain-logs-manager'),
                                ]),
                            Section::make(RivoLang::label('Backups & Wiederherstellung', 'Backups & Restore'))
                                ->compact()
                                ->schema([
                                    Select::make('backup_interval')
                                        ->label(RivoLang::label('Automatisches Backup-Intervall', 'Automated Backup Interval'))
                                        ->options([
                                            'none' => RivoLang::label('Kein automatisches Backup', 'No automated backup'),
                                            'daily' => RivoLang::label('Täglich', 'Daily'),
                                            'weekly' => RivoLang::label('Wöchentlich', 'Weekly'),
                                            'monthly' => RivoLang::label('Monatlich', 'Monthly'),
                                        ])
                                        ->selectablePlaceholder(false)
                                        ->default('none'),
                                    Livewire::make(
                                        WebsiteBackupsManager::class,
                                        fn ($record): array => ['record' => $record]
                                    )->key('web-domain-backups-manager'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Web-Terminal', 'Web Terminal'))
                        ->icon(Heroicon::OutlinedCommandLine)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                WebTerminalPanel::class,
                                fn ($record): array => [
                                    'scope' => 'website',
                                    'serverId' => (int) ($record?->server_id ?? 1),
                                    'webDomainId' => (int) ($record?->domain_id ?? 0),
                                ]
                            )->key('web-domain-web-terminal'),
                        ]),
                ]),
        ]);
    }
}
