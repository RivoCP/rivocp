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
                    Tab::make(RivoLang::label('Domain & PHP', 'Domain & PHP'))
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
                                            'vhostsubdomain' => 'Vhost Subdomain',
                                            'vhostalias' => 'Vhost Alias',
                                            'alias' => 'Alias Domain',
                                            'subdomain' => 'Subdomain',
                                        ])
                                        ->default('vhost'),
                                    Select::make('subdomain')
                                        ->label('Auto-Subdomain')
                                        ->options([
                                            'none' => RivoLang::label('Keine', 'None'),
                                            'www' => 'www.',
                                            '*' => '*. (Wildcard)',
                                        ])
                                        ->default('www'),
                                ]),
                            Section::make(RivoLang::label('PHP-Laufzeit & Ressourcen', 'PHP Runtime & Limits'))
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

                    Tab::make("SSL & Let's Encrypt")
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->schema([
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
                                        ->helperText(RivoLang::label('Aktiviert HTTP/2 Multiplexing auf dem NGINX-Frontend.', 'Enables HTTP/2 multiplexing on the NGINX frontend.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Proxy & Optionen', 'Proxy & Options'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->schema([
                            Section::make(RivoLang::label('Routing & Reverse Proxy', 'Routing & Reverse Proxy'))
                                ->description(RivoLang::label('Standardmäßig läuft NGINX als Reverse Proxy vor Apache2 (Port 8088). Für eigenständige Proxy-Ziele kann ein lokaler Ziel-Port angegeben werden.', 'By default NGINX proxies to Apache2 (port 8088). For standalone proxy targets you can specify a local backend port.'))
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
                                        ->helperText(RivoLang::label('Wählt optimierte NGINX- / Caddy-Regeln für WordPress, Laravel (/public), Nextcloud oder SPAs.', 'Selects optimized NGINX / Caddy rules for WordPress, Laravel (/public), Nextcloud, or SPAs.')),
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
                                ]),
                            Section::make(RivoLang::label('Performance & Sicherheit', 'Performance & Security'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Toggle::make('profile_http3_quic')
                                        ->label('HTTP/3 (QUIC)')
                                        ->default(false),
                                    Toggle::make('profile_brotli')
                                        ->label(RivoLang::label('Brotli-Komprimierung', 'Brotli Compression'))
                                        ->default(true),
                                    Toggle::make('profile_static_cache')
                                        ->label(RivoLang::label('Static File Cache (NGINX)', 'Static File Cache (NGINX)'))
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isNginxAvailable())
                                        ->default(false),
                                    Toggle::make('profile_hsts')
                                        ->label('HSTS (Strict-Transport-Security)')
                                        ->default(true),
                                    Toggle::make('profile_security_headers')
                                        ->label(RivoLang::label('Security-Header (XFO, XCTO, Referrer)', 'Security Headers (XFO, XCTO, Referrer)'))
                                        ->default(true),
                                    Toggle::make('profile_modsecurity')
                                        ->label('ModSecurity WAF (OWASP CRS)')
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isModSecurityAvailable())
                                        ->default(false),
                                    Toggle::make('profile_force_http11')
                                        ->label('Force HTTP/1.1 (Safari 421 Fix)')
                                        ->default(false),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Weiterleitung & Stats', 'Redirect & Stats'))
                        ->icon(Heroicon::OutlinedArrowUturnRight)
                        ->schema([
                            Section::make(RivoLang::label('Weiterleitung, Statistik & Backup', 'Redirects, Statistics & Backup'))
                                ->compact()
                                ->columns(2)
                                ->schema([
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
                                        ->live()
                                        ->default(''),
                                    TextInput::make('redirect_path')
                                        ->label(RivoLang::label('Ziel-URL / Pfad', 'Redirect Path / URL'))
                                        ->placeholder('https://ziel-domain.de/')
                                        ->visible(fn (Get $get): bool => trim((string) ($get('redirect_type') ?? '')) !== ''),
                                    Select::make('stats_type')
                                        ->label(RivoLang::label('Web-Statistik', 'Webstats Program'))
                                        ->options(fn ($record): array => \App\Support\WebServerDetector::webStatsOptions(is_object($record) ? (string) ($record->stats_type ?? '') : null))
                                        ->default(fn (): string => array_key_first(\App\Support\WebServerDetector::webStatsOptions()) ?? ''),
                                    Select::make('backup_interval')
                                        ->label(RivoLang::label('Backup-Intervall', 'Backup Interval'))
                                        ->options([
                                            'none' => RivoLang::label('Kein automatisches Backup', 'No automated backup'),
                                            'daily' => RivoLang::label('Täglich', 'Daily'),
                                            'weekly' => RivoLang::label('Wöchentlich', 'Weekly'),
                                            'monthly' => RivoLang::label('Monatlich', 'Monthly'),
                                        ])
                                        ->default('none'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Webserver-Config', 'Webserver Config'))
                        ->icon(Heroicon::OutlinedCodeBracket)
                        ->schema([
                            Section::make(RivoLang::label('Benutzerdefinierte Webserver-Direktiven', 'Custom Web Server Directives'))
                                ->description(RivoLang::label('Eigene Direktiven-Snippets werden direkt in den VHost dieser Domain eingebunden. Es werden nur installierte Webserver angezeigt.', 'Custom directive snippets are merged directly into this domain\'s vhost. Only installed webservers are shown.'))
                                ->compact()
                                ->schema([
                                    Textarea::make('nginx_directives')
                                        ->label(RivoLang::label('NGINX-Direktiven', 'NGINX Directives'))
                                        ->rows(7)
                                        ->placeholder("# location /custom {\n#     proxy_pass http://127.0.0.1:4000;\n# }")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isNginxAvailable()),
                                    Textarea::make('apache_directives')
                                        ->label(RivoLang::label('Apache2-Direktiven', 'Apache2 Directives'))
                                        ->rows(7)
                                        ->placeholder("# <Directory /var/www/...>\n#     AllowOverride All\n# </Directory>")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isApacheAvailable()),
                                    Textarea::make('caddy_directives')
                                        ->label(RivoLang::label('Caddyfile-Direktiven', 'Caddyfile Directives'))
                                        ->rows(7)
                                        ->placeholder("# handle /api/* {\n#     reverse_proxy 127.0.0.1:4000\n# }")
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->visible(fn (): bool => \App\Support\WebServerDetector::isCaddyAvailable()),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('1-Klick Apps', '1-Click Apps'))
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('1-Klick App-Installer', '1-Click Application Installer'))
                                ->description(RivoLang::label('Installiert WordPress, Nextcloud, Laravel, Matomo, BookStack u. v. m. automatisch inkl. Datenbank & VHost-Profil.', 'Automatically deploys WordPress, Nextcloud, Laravel, Matomo, BookStack, and more with database & VHost profile.'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        WebDomainAppInstaller::class,
                                        fn ($record): array => ['webDomainId' => (int) ($record?->domain_id ?? 0)]
                                    )->key('web-domain-app-installer'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Datenbanken', 'Databases'))
                        ->icon(Heroicon::OutlinedCircleStack)
                        ->badge(fn ($record): ?int => $record ? $record->databases()->count() : null)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                DatabasesRelationManager::class,
                                fn ($record): array => [
                                    'ownerRecord' => $record,
                                    'pageClass' => EditWebDomain::class,
                                ]
                            )->key('web-domain-databases-rm'),
                        ]),

                    Tab::make(RivoLang::label('FTP-Zugänge', 'FTP Accounts'))
                        ->icon(Heroicon::OutlinedFolderArrowDown)
                        ->badge(fn ($record): ?int => $record ? $record->ftpUsers()->count() : null)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                FtpUsersRelationManager::class,
                                fn ($record): array => [
                                    'ownerRecord' => $record,
                                    'pageClass' => EditWebDomain::class,
                                ]
                            )->key('web-domain-ftp-rm'),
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

                    Tab::make(RivoLang::label('Logs & Schutz', 'Logs & Protection'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('1-Klick-Schutz (Hotlink & Rate-Limit)', '1-Click Protection (Hotlink & Rate Limit)'))
                                ->description(RivoLang::label(
                                    'Schützt Bilder/Medien vor fremder Einbettung und begrenzt Anfragen pro IP (z. B. gegen Login-Bruteforce).',
                                    'Protects images/media against hotlinking and rate-limits requests per IP.'
                                ))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('hotlink_protection')
                                        ->label(RivoLang::label('Anti-Hotlink-Schutz', 'Hotlink Protection'))
                                        ->options(['n' => 'Deaktiviert', 'y' => 'Aktiviert (Bilder & Medien schützen)'])
                                        ->default('n')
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
                                ]),
                            Livewire::make(
                                WebsiteLogsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('web-domain-logs-manager'),
                        ]),

                    Tab::make(RivoLang::label('Staging', 'Staging'))
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                WebDomainStagingManager::class,
                                fn ($record): array => ['webDomainId' => (int) ($record?->domain_id ?? 0)]
                            )->key('web-domain-staging-manager'),
                        ]),

                    Tab::make(RivoLang::label('Worker & Queues', 'Workers & Queues'))
                        ->icon(Heroicon::OutlinedQueueList)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                BackgroundWorkersManager::class,
                                fn ($record): array => [
                                    'serverId' => (int) ($record?->server_id ?? 1),
                                    'webDomainId' => (int) ($record?->domain_id ?? 0),
                                ]
                            )->key('web-domain-workers-manager'),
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

                    Tab::make(RivoLang::label('Backups', 'Backups'))
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                WebsiteBackupsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('web-domain-backups-manager'),
                        ]),

                    Tab::make(RivoLang::label('Apps (1-Klick)', '1-Click Apps'))
                        ->icon(Heroicon::OutlinedSquaresPlus)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                WebsiteAppsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('web-domain-apps-manager'),
                        ]),

                    Tab::make(RivoLang::label('Git-Deploy', 'Git Deploy'))
                        ->icon(Heroicon::OutlinedCodeBracketSquare)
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
                ]),
        ]);
    }
}
