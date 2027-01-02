<?php

namespace App\Filament\Resources\Servers\Schemas;

use App\Livewire\BackgroundWorkersManager;
use App\Livewire\CrowdSecCollectionsManager;
use App\Livewire\ServerBackupSchedulesManager;
use App\Livewire\ServerDiagnosticsPanel;
use App\Livewire\ServerFirewallSshManager;
use App\Livewire\ServerHostingPlansManager;
use App\Livewire\ServerMigrationManager;
use App\Livewire\ServerPhpManager;
use App\Livewire\ServerProcessPortMonitor;
use App\Livewire\ServiceTemplateEditor;
use App\Livewire\WebTerminalPanel;
use App\Models\TurnstileSetting;
use App\Services\CloudflareTurnstileProvisioner;
use App\Support\DnsModeResolver;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
use RivoCP\CrowdSec\Models\CrowdSecNode;

class ServerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Server')
                    ->vertical()
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'rivo-website-tabs'])
                    ->tabs([
                        Tab::make(RivoLang::label('Basis & Netzwerk', 'General & Network'))
                            ->icon(Heroicon::OutlinedServer)
                            ->schema([
                                Section::make(RivoLang::label('Server-Identität & aktive Dienste', 'Server Identity & Active Services'))
                                    ->description(RivoLang::label('Hostname, Aktivierungsstatus und aktivierte Server-Rollen dieses Nodes.', 'Hostname, active status, and enabled service roles on this node.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('server_name')
                                            ->label('Hostname (FQDN)')
                                            ->required()
                                            ->maxLength(255),
                                        Toggle::make('active')
                                            ->label(RivoLang::label('Server aktiv', 'Server active'))
                                            ->default(true),
                                        Toggle::make('web_server')->label(RivoLang::label('Webserver (NGINX / Apache2 / Caddy)', 'Web Server (NGINX / Apache2 / Caddy)')),
                                        Toggle::make('mail_server')->label(RivoLang::label('Mailserver (Postfix / Dovecot / Rspamd)', 'Mail Server (Postfix / Dovecot / Rspamd)')),
                                        Toggle::make('dns_server')->label(RivoLang::label('Lokaler DNS-Server (BIND9)', 'Local DNS Server (BIND9)')),
                                        Toggle::make('db_server')->label(RivoLang::label('Datenbankserver (MariaDB / MySQL / PostgreSQL)', 'Database Server (MariaDB / MySQL / PostgreSQL)')),
                                        Toggle::make('firewall_server')->label(RivoLang::label('Firewall (UFW)', 'Firewall (UFW)')),
                                        Toggle::make('file_server')->label(RivoLang::label('Dateiserver (SFTP / FTP)', 'File Server (SFTP / FTP)')),
                                    ]),

                                Section::make(RivoLang::label('Netzwerk, Firewall & Logging', 'Network, Firewall & Logging'))
                                    ->description(RivoLang::label('IP-Konfiguration, Nameserver, Firewall-Modus und Systemprotokolle.', 'IP configuration, nameservers, firewall mode, and system logging.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.server.ip_address')
                                            ->label(RivoLang::label('IPv4-Adresse', 'IPv4 Address'))
                                            ->placeholder('51.89.45.231'),
                                        TextInput::make('ini.server.v6_prefix')
                                            ->label(RivoLang::label('IPv6-Präfix', 'IPv6 Prefix'))
                                            ->placeholder('2001:db8::/64'),
                                        TextInput::make('ini.server.gateway')
                                            ->label('Gateway')
                                            ->placeholder('51.89.45.1'),
                                        TextInput::make('ini.server.nameservers')
                                            ->label('Nameserver')
                                            ->placeholder('1.1.1.1,8.8.8.8'),
                                        TextInput::make('ini.server.netmask')
                                            ->label(RivoLang::label('Subnetzmaske', 'Netmask'))
                                            ->placeholder('255.255.255.0'),
                                        Select::make('ini.server.firewall')
                                            ->label('Firewall')
                                            ->options([
                                                'ufw' => 'UFW (empfohlen)',
                                                'none' => 'Deaktiviert',
                                            ]),
                                        Select::make('ini.server.loglevel')
                                            ->label(RivoLang::label('Log-Level', 'Log Level'))
                                            ->options([
                                                '0' => 'Debug (0)',
                                                '1' => 'Warnungen (1)',
                                                '2' => 'Nur Fehler (2)',
                                            ]),
                                        TextInput::make('ini.server.log_retention')
                                            ->label(RivoLang::label('Log-Aufbewahrung (Tage)', 'Log Retention (Days)'))
                                            ->numeric()
                                            ->placeholder('10'),
                                        Toggle::make('ini.server.monitor_system_updates')
                                            ->label(RivoLang::label('System-Updates automatisch überwachen', 'Monitor System Updates'))
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Web & SSL', 'Web & SSL'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make(RivoLang::label('SSL / Let\'s Encrypt & Schutz', 'SSL / Let\'s Encrypt & Protection'))
                                    ->description(fn ($get): string => (string) ($get('ini.web.server_type') ?? '') === 'caddy'
                                        ? RivoLang::label('Caddy Auto-HTTPS ist aktiv — externes acme.sh / Certbot ist automatisch deaktiviert.', 'Caddy Auto-HTTPS is active — external acme.sh / Certbot is automatically disabled.')
                                        : RivoLang::label('Zertifikatseinstellungen, Ordner-Schutz und Quota-/Traffic-Benachrichtigungen.', 'Certificate settings, folder protection, and quota/traffic notifications.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.web.le_signature_type')
                                            ->label(RivoLang::label('Let\'s Encrypt Schlüsseltyp', 'Let\'s Encrypt Key Type'))
                                            ->options([
                                                'ec-384' => RivoLang::label('ECDSA P-384 (Empfohlen)', 'ECDSA P-384 (Recommended)'),
                                                'rsa-4096' => 'RSA 4096-bit',
                                            ])
                                            ->default('ec-384')
                                            ->selectablePlaceholder(false)
                                            ->visible(fn ($get): bool => (string) ($get('ini.web.server_type') ?? '') !== 'caddy'),
                                        Toggle::make('ini.web.enable_sni')
                                            ->label('SNI aktivieren')
                                            ->visible(fn ($get): bool => (string) ($get('ini.web.server_type') ?? '') !== 'caddy'),
                                        Toggle::make('ini.web.skip_le_check')
                                            ->label(RivoLang::label('Let\'s Encrypt DNS/HTTP-Vorprüfung überspringen', 'Skip Let\'s Encrypt Pre-Check'))
                                            ->visible(fn ($get): bool => (string) ($get('ini.web.server_type') ?? '') !== 'caddy'),
                                        Toggle::make('ini.web.le_auto_cleanup')
                                            ->label(RivoLang::label('Alte LE-Zertifikate automatisch bereinigen', 'Auto-cleanup old LE certs'))
                                            ->visible(fn ($get): bool => (string) ($get('ini.web.server_type') ?? '') !== 'caddy'),
                                        Toggle::make('ini.web.web_folder_protection')
                                            ->label(RivoLang::label('Web-Ordner Schreibschutz (chattr +i)', 'Web Folder Protection (chattr +i)')),
                                        Toggle::make('ini.web.overtraffic_disable_web')
                                            ->label(RivoLang::label('Website bei Traffic-Überschreitung sperren', 'Disable web on overtraffic')),
                                        Toggle::make('ini.web.overquota_db_notify_admin')
                                            ->label(RivoLang::label('Admin bei DB-Quota benachrichtigen', 'Notify admin on DB overquota')),
                                        Toggle::make('ini.web.overquota_db_notify_client')
                                            ->label(RivoLang::label('Kunde bei DB-Quota benachrichtigen', 'Notify client on DB overquota')),
                                    ]),

                                Section::make(RivoLang::label('Webserver & PHP-FPM', 'Web Server & PHP-FPM'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.web.server_type')
                                            ->label(RivoLang::label('Webserver-Typ', 'Web Server Type'))
                                            ->options([
                                                'nginx' => 'NGINX (empfohlen)',
                                                'caddy' => 'Caddy (Auto-HTTPS & HTTP/3 QUIC)',
                                                'hybrid' => 'Hybrid (NGINX HTTP/3 → Apache2)',
                                                'apache' => 'Apache2',
                                            ])
                                            ->live(),
                                        Select::make('ini.web.nginx_repo_channel')
                                            ->label(RivoLang::label('NGINX Paketquelle (nginx.org)', 'NGINX Package Source (nginx.org)'))
                                            ->visible(fn ($get): bool => in_array((string) ($get('ini.web.server_type') ?: 'nginx'), ['nginx', 'hybrid'], true))
                                            ->options([
                                                'mainline' => 'Offizielles NGINX Mainline (nginx.org — HTTP/3 QUIC empfohlen)',
                                                'stable' => 'Offizielles NGINX Stable (nginx.org)',
                                                'distro' => 'Distro-Standard (Debian / Ubuntu / EL)',
                                            ])
                                            ->default('mainline')
                                            ->selectablePlaceholder(false)
                                            ->afterStateHydrated(function (Select $component, $state): void {
                                                if (in_array((string) $state, ['mainline', 'stable', 'distro'], true)) {
                                                    return;
                                                }
                                                $detected = 'distro';
                                                foreach (['/etc/apt/sources.list.d/nginx.list', '/etc/yum.repos.d/nginx.repo'] as $repoFile) {
                                                    if (is_readable($repoFile)) {
                                                        $raw = (string) @file_get_contents($repoFile);
                                                        $detected = str_contains($raw, 'mainline') ? 'mainline' : 'stable';
                                                        break;
                                                    }
                                                }
                                                $component->state($detected);
                                            })
                                            ->helperText(function (): string {
                                                $ver = trim((string) \rivo_shell_exec('nginx -v 2>&1'));
                                                $src = is_file('/etc/apt/sources.list.d/nginx.list') || is_file('/etc/yum.repos.d/nginx.repo')
                                                    ? 'nginx.org aktiv'
                                                    : 'Distro-Paket';

                                                return ($ver !== '' ? $ver . ' · ' : '') . "Quelle: {$src}";
                                            })
                                            ->hintAction(
                                                Action::make('switch_nginx_repo')
                                                    ->label(RivoLang::label('Quelle anwenden & NGINX aktualisieren', 'Apply Source & Upgrade NGINX'))
                                                    ->icon(Heroicon::OutlinedArrowPath)
                                                    ->requiresConfirmation()
                                                    ->modalDescription(RivoLang::label(
                                                        'Konfiguriert die gewählte NGINX-Paketquelle (GPG-Key, APT-Pinning/DNF-Repo), aktualisiert NGINX, stellt /etc/nginx/sites-enabled/* sicher und prüft mit nginx -t vor dem Reload.',
                                                        'Configures the selected NGINX package source (GPG key, APT pinning/DNF repo), upgrades NGINX, ensures /etc/nginx/sites-enabled/*, and verifies with nginx -t before reload.'
                                                    ))
                                                    ->action(function ($record, $get): void {
                                                        $channel = (string) ($get('ini.web.nginx_repo_channel') ?: 'mainline');
                                                        if (! in_array($channel, ['mainline', 'stable', 'distro'], true)) {
                                                            $channel = 'mainline';
                                                        }
                                                        if (\Illuminate\Support\Facades\Schema::hasTable('sys_datalog')) {
                                                            app(\App\Services\DatalogService::class)->record(
                                                                table: 'rivo_nginx_repo',
                                                                action: 'u',
                                                                primaryField: 'server_id',
                                                                primaryId: (int) ($record?->server_id ?? 1),
                                                                oldRecord: [],
                                                                newRecord: [
                                                                    'server_id' => (int) ($record?->server_id ?? 1),
                                                                    'channel' => $channel,
                                                                ],
                                                                serverId: (int) ($record?->server_id ?? 1),
                                                            );
                                                        }
                                                        Notification::make()
                                                            ->title("NGINX-Paketquelle „{$channel}“ in Warteschlange eingereiht")
                                                            ->body('rivocpd konfiguriert das offizielle nginx.org-Repository, aktualisiert NGINX und lädt nach erfolgreichem nginx -t neu.')
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),
                                        TextInput::make('ini.web.caddy_acme_email')
                                            ->label(RivoLang::label('Caddy Auto-HTTPS E-Mail (ACME)', 'Caddy Auto-HTTPS Email (ACME)'))
                                            ->email()
                                            ->placeholder('admin@example.com')
                                            ->visible(fn ($get): bool => (string) ($get('ini.web.server_type') ?? '') === 'caddy')
                                            ->helperText(function (): string {
                                                $ver = trim((string) \rivo_shell_exec('caddy version 2>/dev/null'));

                                                return $ver !== ''
                                                    ? "Installiert: {$ver} · /etc/caddy/sites-enabled/*.caddy"
                                                    : RivoLang::label('Caddy ist noch nicht installiert — über den Button rechts automatisch installieren.', 'Caddy is not installed yet — click the button on the right to install.');
                                            })
                                            ->hintAction(
                                                Action::make('setup_caddy')
                                                    ->label(RivoLang::label('Caddy installieren & konfigurieren', 'Install & Configure Caddy'))
                                                    ->icon(Heroicon::OutlinedArrowPath)
                                                    ->requiresConfirmation()
                                                    ->modalDescription(RivoLang::label(
                                                        'Installiert Caddy aus dem offiziellen Repository (Cloudsmith APT / COPR DNF), richtet /etc/caddy/sites-enabled/*.caddy & Auto-HTTPS ein und validiert mit caddy validate.',
                                                        'Installs Caddy from the official repository (Cloudsmith APT / COPR DNF), sets up /etc/caddy/sites-enabled/*.caddy & Auto-HTTPS, and validates with caddy validate.'
                                                    ))
                                                    ->action(function ($record, $get): void {
                                                        $email = trim((string) ($get('ini.web.caddy_acme_email') ?? ''));
                                                        if (\Illuminate\Support\Facades\Schema::hasTable('sys_datalog')) {
                                                            app(\App\Services\DatalogService::class)->record(
                                                                table: 'rivo_caddy_setup',
                                                                action: 'u',
                                                                primaryField: 'server_id',
                                                                primaryId: (int) ($record?->server_id ?? 1),
                                                                oldRecord: [],
                                                                newRecord: [
                                                                    'server_id' => (int) ($record?->server_id ?? 1),
                                                                    'action' => 'install',
                                                                    'acme_email' => $email,
                                                                ],
                                                                serverId: (int) ($record?->server_id ?? 1),
                                                            );
                                                        }
                                                        Notification::make()
                                                            ->title(RivoLang::label('Caddy-Installation & Konfiguration eingereiht', 'Caddy setup queued'))
                                                            ->body(RivoLang::label('rivocpd installiert Caddy aus dem offiziellen Repo, richtet /etc/caddy/Caddyfile ein und startet den Dienst.', 'rivocpd is installing Caddy from the official repo, configuring /etc/caddy/Caddyfile, and starting the service.'))
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),
                                        Select::make('ini.web.php_fpm_reload_mode')
                                            ->label('PHP-FPM Reload-Modus')
                                            ->options([
                                                'reload' => 'reload (Graceful)',
                                                'restart' => 'restart (Vollständig)',
                                            ]),
                                        TextInput::make('ini.web.php_fpm_init_script')
                                            ->label('Standard PHP-FPM Service')
                                            ->placeholder('php8.5-fpm'),
                                        TextInput::make('ini.web.php_open_basedir')
                                            ->label('Standard PHP open_basedir')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Systempfade (Erweitert)', 'System Paths (Advanced)'))
                                    ->description(RivoLang::label('Nur ändern, wenn Verzeichnisse vom Linux-Standard abweichen.', 'Only change if directories differ from the Linux defaults.'))
                                    ->compact()
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.web.website_basedir')
                                            ->label('Website Basisverzeichnis')
                                            ->placeholder('/var/www'),
                                        TextInput::make('ini.web.website_path')
                                            ->label('Website Pfad-Muster')
                                            ->placeholder('/var/www/clients/client[client_id]/web[website_id]'),
                                        TextInput::make('ini.web.website_symlinks')
                                            ->label('Website Symlinks')
                                            ->columnSpanFull(),
                                        TextInput::make('ini.web.nginx_vhost_conf_dir')
                                            ->label('NGINX VHost Config-Dir')
                                            ->placeholder('/etc/nginx/sites-available'),
                                        TextInput::make('ini.web.nginx_vhost_conf_enabled_dir')
                                            ->label('NGINX VHost Enabled-Dir')
                                            ->placeholder('/etc/nginx/sites-enabled'),
                                        TextInput::make('ini.web.nginx_user')
                                            ->label('NGINX Benutzer')
                                            ->placeholder('www-data'),
                                        TextInput::make('ini.web.nginx_group')
                                            ->label('NGINX Gruppe')
                                            ->placeholder('www-data'),
                                        TextInput::make('ini.web.caddy_vhost_conf_dir')
                                            ->label('Caddy VHost Config-Dir')
                                            ->placeholder('/etc/caddy/sites-available'),
                                        TextInput::make('ini.web.caddy_vhost_conf_enabled_dir')
                                            ->label('Caddy VHost Enabled-Dir')
                                            ->placeholder('/etc/caddy/sites-enabled'),
                                        TextInput::make('ini.web.php_fpm_ini_path')
                                            ->label('PHP-FPM php.ini Pfad')
                                            ->placeholder('/etc/php/8.5/fpm'),
                                        TextInput::make('ini.web.php_fpm_pool_dir')
                                            ->label('PHP-FPM Pool-Verzeichnis')
                                            ->placeholder('/etc/php/8.5/fpm/pool.d'),
                                        TextInput::make('ini.web.php_fpm_socket_dir')
                                            ->label('PHP-FPM Socket-Verzeichnis')
                                            ->placeholder('/var/lib/php8.5-fpm'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('E-Mail & Rspamd', 'Mail & Rspamd'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->schema([
                                Section::make(RivoLang::label('Spamfilter (Rspamd), DKIM & Sicherheit', 'Spamfilter (Rspamd), DKIM & Security'))
                                    ->description(RivoLang::label('Rspamd-Anbindung, DKIM-Signaturstärke und Anti-Spam-Richtlinien.', 'Rspamd connection, DKIM key strength, and anti-spam policies.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.mail.rspamd_url')
                                            ->label('Rspamd Controller URL')
                                            ->placeholder('http://127.0.0.1:11334'),
                                        TextInput::make('ini.mail.rspamd_password')
                                            ->label('Rspamd Controller Passwort')
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password')
                                            ->placeholder(RivoLang::label('Rspamd Passwort (optional)', 'Rspamd password (optional)')),
                                        TextInput::make('ini.mail.rspamd_redis_servers')
                                            ->label('Rspamd Redis-Server')
                                            ->placeholder('127.0.0.1'),
                                        Select::make('ini.mail.dkim_strength')
                                            ->label(RivoLang::label('DKIM-Schlüssellänge', 'DKIM Key Strength'))
                                            ->options([
                                                '2048' => '2048 Bit (empfohlen)',
                                                '4096' => '4096 Bit',
                                            ]),
                                        TextInput::make('ini.mail.realtime_blackhole_list')
                                            ->label('RBL / DNSBL Listen')
                                            ->placeholder('zen.spamhaus.org')
                                            ->columnSpanFull(),
                                        Toggle::make('ini.mail.rspamd_dmarc_enforcement')
                                            ->label(RivoLang::label('Rspamd DMARC-Prüfung erzwingen', 'Enforce Rspamd DMARC')),
                                        Toggle::make('ini.mail.reject_sender_login_mismatch')
                                            ->label(RivoLang::label('Absender-/Login-Abweichung ablehnen', 'Reject sender/login mismatch')),
                                    ]),

                                Section::make(RivoLang::label('Postfach-Limits & Quotas', 'Mailbox Limits & Quotas'))
                                    ->compact()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('ini.mail.message_size_limit')
                                            ->label(RivoLang::label('Max. Nachrichtengröße (MB)', 'Max Message Size (MB)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        TextInput::make('ini.mail.mailbox_size_limit')
                                            ->label(RivoLang::label('Standard Postfach-Limit (MB)', 'Default Mailbox Limit (MB)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        TextInput::make('ini.mail.overquota_notify_threshold')
                                            ->label(RivoLang::label('Quota-Warnschwelle (%)', 'Overquota Threshold (%)'))
                                            ->numeric()
                                            ->placeholder('90'),
                                        Toggle::make('ini.mail.mailbox_quota_stats')
                                            ->label(RivoLang::label('Quota-Statistiken erfassen', 'Collect Quota Stats')),
                                        Toggle::make('ini.mail.overquota_notify_admin')
                                            ->label(RivoLang::label('Admin benachrichtigen', 'Notify Admin')),
                                        Toggle::make('ini.mail.overquota_notify_client')
                                            ->label(RivoLang::label('Kunde benachrichtigen', 'Notify Client')),
                                    ]),

                                Section::make(RivoLang::label('Ausgehender SMTP-Relayhost', 'Outbound SMTP Relayhost'))
                                    ->description(RivoLang::label('Optionaler Smarthost für ausgehende E-Mails (leer lassen für direkten Versand).', 'Optional smarthost for outbound mail (leave blank for direct delivery).'))
                                    ->compact()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('ini.mail.relayhost')
                                            ->label('Relayhost')
                                            ->autocomplete('off')
                                            ->placeholder('smtp.example.com:587'),
                                        TextInput::make('ini.mail.relayhost_user')
                                            ->label('Relayhost Benutzer')
                                            ->autocomplete('off'),
                                        TextInput::make('ini.mail.relayhost_password')
                                            ->label('Relayhost Passwort')
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password'),
                                    ]),

                                Section::make(RivoLang::label('Mail-Systempfade & UID/GID (Erweitert)', 'Mail System Paths & UID/GID (Advanced)'))
                                    ->compact()
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.mail.maildir_path')
                                            ->label('Maildir Pfad')
                                            ->placeholder('/var/vmail/[domain]/[localpart]'),
                                        TextInput::make('ini.mail.homedir_path')
                                            ->label('Homedir Pfad')
                                            ->placeholder('/var/vmail'),
                                        TextInput::make('ini.mail.dkim_path')
                                            ->label('DKIM Schlüssel-Verzeichnis')
                                            ->placeholder('/var/lib/amavis/dkim'),
                                        TextInput::make('ini.mail.mailuser_name')
                                            ->label('Mailuser Name')
                                            ->placeholder('vmail'),
                                        TextInput::make('ini.mail.mailuser_group')
                                            ->label('Mailuser Gruppe')
                                            ->placeholder('vmail'),
                                        TextInput::make('ini.mail.mailuser_uid')
                                            ->label('Mailuser UID')
                                            ->numeric()
                                            ->placeholder('5000'),
                                        TextInput::make('ini.mail.mailuser_gid')
                                            ->label('Mailuser GID')
                                            ->numeric()
                                            ->placeholder('5000'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Backup & Rescue', 'Backup & Rescue'))
                            ->icon(Heroicon::OutlinedArchiveBox)
                            ->schema([
                                Section::make(RivoLang::label('Lokale Backups', 'Local Backups'))
                                    ->description(RivoLang::label('Für verschlüsselte Offsite-Backups (Borg/S3/SFTP) siehe System → Offsite-Backups.', 'For encrypted offsite backups (Borg/S3/SFTP) see System → Offsite Backups.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.server.backup_mode')
                                            ->label('Backup-Modus')
                                            ->options([
                                                'userzip' => 'Benutzer-ZIP (userzip)',
                                                'rootgz' => 'Root tar.gz (rootgz)',
                                            ]),
                                        TextInput::make('ini.server.backup_time')
                                            ->label(RivoLang::label('Backup-Uhrzeit (HH:MM)', 'Backup Time (HH:MM)'))
                                            ->placeholder('02:00'),
                                        TextInput::make('ini.server.backup_dir')
                                            ->label('Backup-Verzeichnis')
                                            ->placeholder('/var/backup'),
                                        TextInput::make('ini.server.backup_tmp')
                                            ->label('Temporäres Verzeichnis')
                                            ->placeholder('/tmp'),
                                        TextInput::make('ini.server.sysbackup_copies')
                                            ->label(RivoLang::label('Anzahl System-Backups', 'System Backup Copies'))
                                            ->numeric()
                                            ->placeholder('3'),
                                        Toggle::make('ini.server.backup_mysqldump_single_transaction')
                                            ->label(RivoLang::label('mysqldump --single-transaction verwenden', 'Use mysqldump --single-transaction')),
                                        Toggle::make('ini.server.backup_dir_is_mount')
                                            ->label(RivoLang::label('Backup-Verzeichnis ist ein Mountpoint', 'Backup directory is a mount')),
                                        Toggle::make('ini.server.backup_delete')
                                            ->label(RivoLang::label('Backups beim Löschen der Domain entfernen', 'Delete backups on domain removal')),
                                    ]),

                                Section::make(RivoLang::label('Automatischer Dienst-Neustart (Rescue)', 'Automatic Service Rescue'))
                                    ->description(RivoLang::label('Legt fest, welche Dienste bei einem Ausfall automatisch neu gestartet werden dürfen.', 'Controls which services may be restarted automatically on failure.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('ini.rescue.try_rescue')
                                            ->label(RivoLang::label('Automatische Wiederherstellung aktivieren', 'Enable Rescue Mode'))
                                            ->columnSpanFull(),
                                        Toggle::make('ini.rescue.do_not_try_rescue_httpd')
                                            ->label(RivoLang::label('Webserver NICHT automatisch neu starten', 'Do NOT rescue Webserver')),
                                        Toggle::make('ini.rescue.do_not_try_rescue_mysql')
                                            ->label(RivoLang::label('Datenbank NICHT automatisch neu starten', 'Do NOT rescue Database')),
                                        Toggle::make('ini.rescue.do_not_try_rescue_mail')
                                            ->label(RivoLang::label('Mailserver NICHT automatisch neu starten', 'Do NOT rescue Mailserver')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('DNS & Cloudflare', 'DNS & Cloudflare'))
                            ->icon(Heroicon::OutlinedGlobeEuropeAfrica)
                            ->badge(fn (): string => DnsModeResolver::isCloudflareActive() ? 'Cloudflare' : 'BIND9')
                            ->badgeColor(fn (): string => DnsModeResolver::isCloudflareActive() ? 'success' : 'gray')
                            ->schema([
                                Section::make(RivoLang::label('Cloudflare DNS-Integration (Zwei-Wege-Sync)', 'Cloudflare DNS Integration (Two-Way Sync)'))
                                    ->description(RivoLang::label('Wenn Cloudflare mit API-Token aktiv ist, werden alle DNS-Zonen & Einträge direkt über Cloudflare statt über lokales BIND9 verwaltet.', 'When Cloudflare is active with an API token, all DNS zones & records are managed via Cloudflare instead of local BIND9.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('cf_status_banner')
                                            ->label(RivoLang::label('Aktiver DNS-Modus', 'Active DNS Mode'))
                                            ->content(function (): HtmlString {
                                                $cf = DnsModeResolver::activeCloudflareProvider();
                                                if ($cf !== null) {
                                                    $name = e((string) ($cf->name ?: 'Cloudflare'));
                                                    return new HtmlString(
                                                        '<span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">'
                                                        . '<i class="fa-solid fa-cloud"></i> Cloudflare aktiv (' . $name . ') — Zwei-Wege-Sync & ACME DNS-01 aktiv'
                                                        . '</span>'
                                                    );
                                                }

                                                return new HtmlString(
                                                    '<span class="inline-flex items-center gap-2 rounded-full bg-gray-500/15 px-3 py-1 text-xs font-semibold text-gray-700 dark:text-gray-300">'
                                                    . '<i class="fa-solid fa-server"></i> Lokaler BIND9-Modus (kein aktiver Cloudflare API-Token hinterlegt)'
                                                    . '</span>'
                                                );
                                            })
                                            ->columnSpanFull(),
                                        Toggle::make('cf.active')
                                            ->label(RivoLang::label('Cloudflare aktivieren', 'Enable Cloudflare'))
                                            ->helperText(RivoLang::label('Schaltet das gesamte Panel in den Cloudflare-Modus (sobald ein API-Token gespeichert ist).', 'Switches the panel into Cloudflare mode (once an API token is saved).')),
                                        Toggle::make('cf.default_proxied')
                                            ->label(RivoLang::label('Orange-Cloud Proxy standardmäßig aktiv', 'Enable Orange-Cloud Proxy by default')),
                                        TextInput::make('cf.name')
                                            ->label(RivoLang::label('Anbieter-Name', 'Provider Name'))
                                            ->placeholder('Cloudflare')
                                            ->maxLength(128),
                                        TextInput::make('cf.account_id')
                                            ->label('Cloudflare Account-ID')
                                            ->placeholder('optional')
                                            ->maxLength(128),
                                        TextInput::make('cf.api_token')
                                            ->label(RivoLang::label('Cloudflare API-Token (Zone:DNS:Edit)', 'Cloudflare API Token (Zone:DNS:Edit)'))
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password')
                                            ->placeholder(fn (): string => DnsModeResolver::isCloudflareActive()
                                                ? RivoLang::label('•••••••• (gespeichert — leer lassen zum Beibehalten)', '•••••••• (saved — leave blank to keep)')
                                                : RivoLang::label('Neuen Cloudflare API-Token einfügen', 'Paste Cloudflare API Token'))
                                            ->helperText(RivoLang::label('Wird verschlüsselt in rivo_dns_providers gespeichert. Leer lassen, um den bestehenden Token beizubehalten.', 'Stored encrypted in rivo_dns_providers. Leave blank to keep the existing token.'))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Cloudflare Turnstile (Login-Botschutz)', 'Cloudflare Turnstile (Login Bot Protection)'))
                                    ->description(RivoLang::label('Schützt den RivoCP-Login vor Bots. Kann bei aktivem Cloudflare-Token (mit Account → Turnstile:Edit) mit einem Klick automatisch eingerichtet werden.', 'Protects RivoCP login against bots. Can be auto-provisioned in 1 click when Cloudflare is active (requires Account → Turnstile:Edit).'))
                                    ->compact()
                                    ->headerActions([
                                        Action::make('auto_provision_turnstile')
                                            ->label(RivoLang::label('Turnstile automatisch einrichten', 'Auto-Provision Turnstile'))
                                            ->icon(Heroicon::OutlinedSparkles)
                                            ->color('primary')
                                            ->visible(fn (): bool => DnsModeResolver::isCloudflareActive())
                                            ->action(function (): void {
                                                $res = app(CloudflareTurnstileProvisioner::class)->provisionForPanel();
                                                Notification::make()
                                                    ->title($res['ok']
                                                        ? RivoLang::label('Cloudflare Turnstile eingerichtet', 'Cloudflare Turnstile provisioned')
                                                        : RivoLang::label('Turnstile-Einrichtung nicht möglich', 'Turnstile provisioning failed'))
                                                    ->body($res['message'])
                                                    ->status($res['ok'] ? 'success' : 'warning')
                                                    ->send();
                                            }),
                                    ])
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('turnstile_status_banner')
                                            ->label(RivoLang::label('Turnstile-Status', 'Turnstile Status'))
                                            ->content(function (): HtmlString {
                                                $ts = DbSchema::hasTable('rivo_turnstile_settings') ? TurnstileSetting::query()->find(1) : null;
                                                if ($ts && $ts->enabled === 'y' && ! empty($ts->site_key)) {
                                                    return new HtmlString(
                                                        '<span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">'
                                                        . '<i class="fa-solid fa-shield-check"></i> Turnstile aktiv · Sitekey: ' . e((string) $ts->site_key)
                                                        . '</span>'
                                                    );
                                                }

                                                return new HtmlString(
                                                    '<span class="inline-flex items-center gap-2 rounded-full bg-gray-500/15 px-3 py-1 text-xs font-semibold text-gray-700 dark:text-gray-300">'
                                                    . '<i class="fa-solid fa-shield"></i> Turnstile noch nicht aktiv'
                                                    . '</span>'
                                                );
                                            })
                                            ->columnSpanFull(),
                                        Toggle::make('turnstile.enabled')
                                            ->label(RivoLang::label('Turnstile im Login aktivieren', 'Enable Turnstile on Login')),
                                        Select::make('turnstile.theme')
                                            ->label('Widget-Theme')
                                            ->options([
                                                'auto' => 'Automatisch (auto)',
                                                'light' => 'Hell (light)',
                                                'dark' => 'Dunkel (dark)',
                                            ])
                                            ->default('auto'),
                                        TextInput::make('turnstile.site_key')
                                            ->label('Turnstile Sitekey')
                                            ->placeholder('0x4AAAAAAA...')
                                            ->maxLength(128),
                                        TextInput::make('turnstile.secret_key')
                                            ->label('Turnstile Secret Key')
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password')
                                            ->placeholder(RivoLang::label('Leer lassen zum Beibehalten', 'Leave blank to keep')),
                                        TextInput::make('turnstile.allowed_hostnames')
                                            ->label(RivoLang::label('Erlaubte Hostnamen (kommagetrennt)', 'Allowed Hostnames (comma-separated)'))
                                            ->placeholder('web.le-wi.xyz')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Lokaler BIND9-Nameserver', 'Local BIND9 Nameserver'))
                                    ->description(RivoLang::label('Nur relevant, wenn lokale BIND9-Zonen statt Cloudflare betrieben werden.', 'Only relevant when running local BIND9 zones instead of Cloudflare.'))
                                    ->compact()
                                    ->collapsible()
                                    ->collapsed(fn (): bool => DnsModeResolver::isCloudflareActive())
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.dns.bind_zonefiles_dir')
                                            ->label('Zonendateien-Verzeichnis')
                                            ->placeholder('/etc/bind'),
                                        TextInput::make('ini.dns.bind_keyfiles_dir')
                                            ->label('DNSSEC Key-Verzeichnis')
                                            ->placeholder('/etc/bind/keys'),
                                        TextInput::make('ini.dns.named_conf_path')
                                            ->label('named.conf Pfad')
                                            ->placeholder('/etc/bind/named.conf'),
                                        TextInput::make('ini.dns.named_conf_local_path')
                                            ->label('named.conf.local Pfad')
                                            ->placeholder('/etc/bind/named.conf.local'),
                                        TextInput::make('ini.dns.bind_user')
                                            ->label('BIND Benutzer')
                                            ->placeholder('bind'),
                                        TextInput::make('ini.dns.bind_group')
                                            ->label('BIND Gruppe')
                                            ->placeholder('bind'),
                                        Toggle::make('ini.dns.disable_bind_log')
                                            ->label(RivoLang::label('BIND-Logging deaktivieren', 'Disable BIND Logging'))
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('CrowdSec (IPS)', 'CrowdSec (IPS)'))
                            ->icon(Heroicon::OutlinedShieldExclamation)
                            ->badge(function ($record): string {
                                $node = self::resolveCrowdSecNode($record?->server_id);
                                return ($node && $node->active === 'y')
                                    ? RivoLang::label('Aktiv', 'Active')
                                    : RivoLang::label('Aus', 'Off');
                            })
                            ->badgeColor(function ($record): string {
                                $node = self::resolveCrowdSecNode($record?->server_id);
                                return ($node && $node->active === 'y') ? 'success' : 'gray';
                            })
                            ->schema([
                                Section::make(RivoLang::label('CrowdSec Intrusion Prevention (Node & Bouncer)', 'CrowdSec Intrusion Prevention (Node & Bouncer)'))
                                    ->description(RivoLang::label('Erkennt und blockiert Brute-Force-Angriffe, Scanner und Exploits automatisch auf Firewall-/Webserver-Ebene. Aktive Sperren findest du unter Security → CrowdSec (IPS).', 'Automatically detects and blocks brute-force attacks, scanners, and exploits at firewall/web level. View active bans under Security → CrowdSec (IPS).'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('crowdsec_status_banner')
                                            ->label(RivoLang::label('CrowdSec-Status', 'CrowdSec Status'))
                                            ->content(function ($record): HtmlString {
                                                $node = self::resolveCrowdSecNode($record?->server_id);
                                                if ($node && $node->active === 'y') {
                                                    $bouncer = e((string) ($node->bouncer_type ?: 'nftables'));
                                                    $lapi = e((string) ($node->lapi_url ?: 'http://127.0.0.1:8080'));
                                                    return new HtmlString(
                                                        '<span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">'
                                                        . '<i class="fa-solid fa-shield-halved"></i> CrowdSec aktiv · Bouncer: ' . $bouncer . ' · LAPI: ' . $lapi
                                                        . '</span>'
                                                    );
                                                }

                                                return new HtmlString(
                                                    '<span class="inline-flex items-center gap-2 rounded-full bg-gray-500/15 px-3 py-1 text-xs font-semibold text-gray-700 dark:text-gray-300">'
                                                    . '<i class="fa-solid fa-shield"></i> CrowdSec deaktiviert — unten aktivieren & speichern'
                                                    . '</span>'
                                                );
                                            })
                                            ->columnSpanFull(),
                                        Toggle::make('crowdsec.active')
                                            ->label(RivoLang::label('CrowdSec IPS aktivieren', 'Enable CrowdSec IPS'))
                                            ->columnSpanFull(),
                                        Select::make('crowdsec.role')
                                            ->label(RivoLang::label('Node-Rolle', 'Node Role'))
                                            ->options([
                                                'standalone' => 'Standalone (Einzelserver)',
                                                'lapi_master' => 'LAPI Master (Cluster-Zentrale)',
                                                'agent' => 'Cluster Agent (Slave)',
                                            ])
                                            ->default('standalone'),
                                        Select::make('crowdsec.bouncer_type')
                                            ->label('Bouncer-Typ')
                                            ->options([
                                                'nftables' => 'Firewall Bouncer (nftables — empfohlen)',
                                                'nginx' => 'NGINX Bouncer',
                                                'iptables' => 'Firewall Bouncer (iptables)',
                                                'cloudflare' => 'Cloudflare Bouncer',
                                            ])
                                            ->default('nftables'),
                                        TextInput::make('crowdsec.lapi_url')
                                            ->label('LAPI URL')
                                            ->placeholder('http://127.0.0.1:8080')
                                            ->default('http://127.0.0.1:8080'),
                                        TextInput::make('crowdsec.bouncer_api_key')
                                            ->label('Bouncer API-Key')
                                            ->password()
                                            ->revealable()
                                            ->autocomplete('new-password')
                                            ->placeholder(function ($record): string {
                                                $node = self::resolveCrowdSecNode($record?->server_id);
                                                return ($node && $node->decryptedApiKey() !== '')
                                                    ? RivoLang::label('•••••••• (gespeichert — leer lassen zum Beibehalten)', '•••••••• (saved — leave blank to keep)')
                                                    : RivoLang::label('Bouncer API-Key (optional)', 'Bouncer API key (optional)');
                                            }),
                                    ]),

                                Section::make(RivoLang::label('Schutz-Collections (CrowdSec Hub)', 'Protection Collections (CrowdSec Hub)'))
                                    ->compact()
                                    ->schema([
                                        Livewire::make(
                                            CrowdSecCollectionsManager::class,
                                            fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                        )->key('crowdsec-collections-mgr'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('System-Diagnose', 'System Diagnostics'))
                            ->icon(Heroicon::OutlinedCheckBadge)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerDiagnosticsPanel::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-diagnostics-panel'),
                            ]),

                        Tab::make(RivoLang::label('Hosting-Tarife', 'Hosting Plans'))
                            ->icon(Heroicon::OutlinedRectangleStack)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerHostingPlansManager::class
                                )->key('server-hosting-plans-manager'),
                            ]),

                        Tab::make(RivoLang::label('Backup-Pläne & Restore', 'Backup Schedules & Restore'))
                            ->icon(Heroicon::OutlinedClock)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerBackupSchedulesManager::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-backup-schedules-manager'),
                            ]),

                        Tab::make(RivoLang::label('PHP-Extensions & php.ini', 'PHP Extensions & php.ini'))
                            ->icon(Heroicon::OutlinedCodeBracketSquare)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerPhpManager::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-php-manager'),
                            ]),

                        Tab::make(RivoLang::label('Prozesse & Ports', 'Processes & Ports'))
                            ->icon(Heroicon::OutlinedCpuChip)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerProcessPortMonitor::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-process-port-monitor'),
                            ]),

                        Tab::make(RivoLang::label('Firewall & SSH', 'Firewall & SSH'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    ServerFirewallSshManager::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-firewall-ssh-manager'),
                            ]),

                        Tab::make(RivoLang::label('Worker & Daemons', 'Workers & Daemons'))
                            ->icon(Heroicon::OutlinedQueueList)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    BackgroundWorkersManager::class,
                                    fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1), 'webDomainId' => 0]
                                )->key('server-workers-manager'),
                            ]),

                        Tab::make(RivoLang::label('Web-Terminal', 'Web Terminal'))
                            ->icon(Heroicon::OutlinedCommandLine)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Livewire::make(
                                    WebTerminalPanel::class,
                                    fn ($record): array => ['scope' => 'server', 'serverId' => (int) ($record?->server_id ?? 1)]
                                )->key('server-web-terminal'),
                            ]),

                        Tab::make(RivoLang::label('Service-Templates', 'Service Templates'))
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Section::make(RivoLang::label('Service-Template-Editor (conf-custom)', 'Service Template Editor (conf-custom)'))
                                    ->description(RivoLang::label(
                                        'Bearbeite NGINX-, Caddy-, Apache2-, PHP-FPM-, Rspamd-, Sieve- und BIND9-Templates Update-sicher als conf-custom-Override mit Live-Vorschau, Diff, Validierung und Auto-Rollback.',
                                        'Edit NGINX, Caddy, Apache2, PHP-FPM, Rspamd, Sieve, and BIND9 templates safely as conf-custom overrides with live preview, diff, validation, and automatic rollback.'
                                    ))
                                    ->compact()
                                    ->schema([
                                        Livewire::make(
                                            ServiceTemplateEditor::class,
                                            fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                        )->key('service-template-editor'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Migration & Import', 'Migration & Import'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->visible(fn (): bool => auth()->user()?->typ === 'admin')
                            ->schema([
                                Section::make(RivoLang::label('Server-Migration & Backup-Konverter', 'Server Migration & Backup Converter'))
                                    ->description(RivoLang::label(
                                        'Analysiert und importiert Websites, Datenbanken, Postfächer und DNS-Zonen aus bestehenden Hosting-Backups mit Dry-Run-Vorschau.',
                                        'Analyzes and imports websites, databases, mailboxes, and DNS zones from existing hosting backups with dry-run previews.'
                                    ))
                                    ->compact()
                                    ->schema([
                                        Livewire::make(
                                            ServerMigrationManager::class,
                                            fn ($record): array => ['serverId' => (int) ($record?->server_id ?? 1)]
                                        )->key('server-migration-manager'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Experten (INI)', 'Expert (INI)'))
                            ->icon(Heroicon::OutlinedCodeBracket)
                            ->schema([
                                Section::make(RivoLang::label('Vollständige Server-Konfiguration (INI)', 'Raw Server Configuration (INI)'))
                                    ->description(RivoLang::label('Direktzugriff auf alle INI-Sektionen (inkl. Jailkit, Cron, Vlogger). Direkte Änderungen hier haben beim Speichern Vorrang vor den Tabs.', 'Direct access to all INI sections (incl. Jailkit, Cron, Vlogger). Direct edits here take precedence over tab fields on save.'))
                                    ->compact()
                                    ->schema([
                                        Textarea::make('config')
                                            ->label('server.config (INI)')
                                            ->rows(28)
                                            ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    private static function resolveCrowdSecNode(?int $serverId): ?CrowdSecNode
    {
        if (! $serverId) {
            return null;
        }

        try {
            if (! DbSchema::hasTable('rivo_crowdsec_nodes')) {
                return null;
            }

            return CrowdSecNode::query()->where('server_id', $serverId)->first();
        } catch (\Throwable) {
            return null;
        }
    }
}
