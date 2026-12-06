<?php

namespace App\Filament\Resources\Servers\Schemas;

use App\Support\RivoLang;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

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
                        Tab::make(RivoLang::label('Server & Netzwerk', 'Server & Network'))
                            ->icon(Heroicon::OutlinedServer)
                            ->schema([
                                Section::make(RivoLang::label('Basis & aktive Dienste', 'General & Active Services'))
                                    ->description(RivoLang::label('Hostname, Aktivierungsstatus und aktivierte Server-Rollen.', 'Hostname, active status, and enabled server roles.'))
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
                                        Toggle::make('web_server')->label(RivoLang::label('Webserver (NGINX / Apache2)', 'Web Server (NGINX / Apache2)')),
                                        Toggle::make('mail_server')->label(RivoLang::label('Mailserver (Postfix / Dovecot / Rspamd)', 'Mail Server (Postfix / Dovecot / Rspamd)')),
                                        Toggle::make('dns_server')->label(RivoLang::label('DNS-Server (BIND9)', 'DNS Server (BIND9)')),
                                        Toggle::make('db_server')->label(RivoLang::label('Datenbankserver (MariaDB / MySQL / PostgreSQL)', 'Database Server (MariaDB / MySQL / PostgreSQL)')),
                                        Toggle::make('firewall_server')->label(RivoLang::label('Firewall (UFW)', 'Firewall (UFW)')),
                                        Toggle::make('file_server')->label(RivoLang::label('Dateiserver (SFTP / FTP)', 'File Server (SFTP / FTP)')),
                                    ]),

                                Section::make(RivoLang::label('Netzwerk & Logging ([server])', 'Network & Logging ([server])'))
                                    ->description(RivoLang::label('IP-Konfiguration, Nameserver, Firewall-Backend und Protokollierung.', 'IP configuration, nameservers, firewall backend, and logging.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.server.ip_address')
                                            ->label(RivoLang::label('IPv4-Adresse', 'IPv4 Address'))
                                            ->placeholder('51.89.45.231'),
                                        TextInput::make('ini.server.netmask')
                                            ->label(RivoLang::label('Subnetzmaske', 'Netmask'))
                                            ->placeholder('255.255.255.0'),
                                        TextInput::make('ini.server.gateway')
                                            ->label('Gateway')
                                            ->placeholder('51.89.45.1'),
                                        TextInput::make('ini.server.nameservers')
                                            ->label('Nameserver')
                                            ->placeholder('1.1.1.1,8.8.8.8'),
                                        TextInput::make('ini.server.v6_prefix')
                                            ->label(RivoLang::label('IPv6-Präfix', 'IPv6 Prefix'))
                                            ->placeholder('2001:db8::/64'),
                                        Select::make('ini.server.firewall')
                                            ->label('Firewall')
                                            ->options([
                                                'ufw' => 'UFW (empfohlen)',
                                                'bastille' => 'Bastille',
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
                                        Toggle::make('ini.server.auto_network_configuration')
                                            ->label(RivoLang::label('Automatische Netzwerkkonfiguration', 'Auto Network Configuration')),
                                        Toggle::make('ini.server.monitor_system_updates')
                                            ->label(RivoLang::label('System-Updates überwachen', 'Monitor System Updates')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Web & PHP', 'Web & PHP'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make(RivoLang::label('Webserver & Verzeichnisse ([web])', 'Web Server & Paths ([web])'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.web.server_type')
                                            ->label(RivoLang::label('Webserver-Typ', 'Web Server Type'))
                                            ->options([
                                                'nginx' => 'NGINX',
                                                'apache' => 'Apache2',
                                            ]),
                                        TextInput::make('ini.web.website_basedir')
                                            ->label('Website Basisverzeichnis')
                                            ->placeholder('/var/www'),
                                        TextInput::make('ini.web.website_path')
                                            ->label('Website Pfad-Muster')
                                            ->placeholder('/var/www/clients/client[client_id]/web[website_id]'),
                                        TextInput::make('ini.web.website_symlinks')
                                            ->label('Website Symlinks')
                                            ->placeholder('/var/www/[website_domain]/:/var/www/clients/client[client_id]/[website_domain]/'),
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
                                        Toggle::make('ini.web.apps_vhost_enabled')
                                            ->label(RivoLang::label('Apps-VHost aktivieren', 'Enable Apps VHost')),
                                        TextInput::make('ini.web.apps_vhost_port')
                                            ->label('Apps-VHost Port')
                                            ->placeholder('8081'),
                                    ]),

                                Section::make(RivoLang::label('PHP-FPM & Sicherheit', 'PHP-FPM & Security'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.web.php_fpm_init_script')
                                            ->label('PHP-FPM Service / Init-Script')
                                            ->placeholder('php8.5-fpm'),
                                        TextInput::make('ini.web.php_fpm_ini_path')
                                            ->label('PHP-FPM php.ini Pfad')
                                            ->placeholder('/etc/php/8.5/fpm'),
                                        TextInput::make('ini.web.php_fpm_pool_dir')
                                            ->label('PHP-FPM Pool-Verzeichnis')
                                            ->placeholder('/etc/php/8.5/fpm/pool.d'),
                                        TextInput::make('ini.web.php_fpm_socket_dir')
                                            ->label('PHP-FPM Socket-Verzeichnis')
                                            ->placeholder('/var/lib/php8.5-fpm'),
                                        Select::make('ini.web.php_fpm_reload_mode')
                                            ->label('PHP-FPM Reload-Modus')
                                            ->options([
                                                'reload' => 'reload (Graceful)',
                                                'restart' => 'restart (Vollständig)',
                                            ]),
                                        Select::make('ini.web.security_level')
                                            ->label(RivoLang::label('Sicherheitsstufe', 'Security Level'))
                                            ->options([
                                                '20' => 'Hoch (20 — empfohlen)',
                                                '10' => 'Mittel (10)',
                                            ]),
                                        TextInput::make('ini.web.php_open_basedir')
                                            ->label('Standard PHP open_basedir')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('SSL / Let\'s Encrypt & Schutz', 'SSL / Let\'s Encrypt & Protection'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('ini.web.enable_sni')
                                            ->label('SNI aktivieren'),
                                        Toggle::make('ini.web.skip_le_check')
                                            ->label(RivoLang::label('Let\'s Encrypt DNS/HTTP-Vorprüfung überspringen', 'Skip Let\'s Encrypt Pre-Check')),
                                        Select::make('ini.web.le_signature_type')
                                            ->label(RivoLang::label('Let\'s Encrypt Schlüsseltyp', 'Let\'s Encrypt Key Type'))
                                            ->options([
                                                'ec-256' => 'ECDSA P-256 (ec-256, empfohlen)',
                                                'ec-384' => 'ECDSA P-384 (ec-384)',
                                                'rsa-4096' => 'RSA 4096-bit (rsa-4096)',
                                            ]),
                                        Toggle::make('ini.web.le_auto_cleanup')
                                            ->label(RivoLang::label('Alte LE-Zertifikate automatisch bereinigen', 'Auto-cleanup old LE certs')),
                                        Toggle::make('ini.web.web_folder_protection')
                                            ->label(RivoLang::label('Web-Ordner Schreibschutz (chattr +i)', 'Web Folder Protection (chattr +i)')),
                                        Toggle::make('ini.web.overtraffic_disable_web')
                                            ->label(RivoLang::label('Website bei Traffic-Überschreitung sperren', 'Disable web on overtraffic')),
                                        Toggle::make('ini.web.overquota_db_notify_admin')
                                            ->label(RivoLang::label('Admin bei DB-Quota-Überschreitung benachrichtigen', 'Notify admin on DB overquota')),
                                        Toggle::make('ini.web.overquota_db_notify_client')
                                            ->label(RivoLang::label('Kunde bei DB-Quota-Überschreitung benachrichtigen', 'Notify client on DB overquota')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('E-Mail & Rspamd', 'Mail & Rspamd'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->schema([
                                Section::make(RivoLang::label('Mail-Verzeichnisse & Limits ([mail])', 'Mail Paths & Limits ([mail])'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.mail.maildir_path')
                                            ->label('Maildir Pfad')
                                            ->placeholder('/var/vmail/[domain]/[localpart]'),
                                        TextInput::make('ini.mail.homedir_path')
                                            ->label('Homedir Pfad')
                                            ->placeholder('/var/vmail'),
                                        TextInput::make('ini.mail.mailuser_uid')
                                            ->label('Mailuser UID')
                                            ->numeric()
                                            ->placeholder('5000'),
                                        TextInput::make('ini.mail.mailuser_gid')
                                            ->label('Mailuser GID')
                                            ->numeric()
                                            ->placeholder('5000'),
                                        TextInput::make('ini.mail.mailuser_name')
                                            ->label('Mailuser Name')
                                            ->placeholder('vmail'),
                                        TextInput::make('ini.mail.mailuser_group')
                                            ->label('Mailuser Gruppe')
                                            ->placeholder('vmail'),
                                        TextInput::make('ini.mail.message_size_limit')
                                            ->label(RivoLang::label('Max. Nachrichtengröße (MB)', 'Max Message Size (MB)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        TextInput::make('ini.mail.mailbox_size_limit')
                                            ->label(RivoLang::label('Standard Postfach-Limit (MB)', 'Default Mailbox Size Limit (MB)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        TextInput::make('ini.mail.overquota_notify_threshold')
                                            ->label(RivoLang::label('Quota-Warnschwelle (%)', 'Overquota Threshold (%)'))
                                            ->numeric()
                                            ->placeholder('90'),
                                        Toggle::make('ini.mail.mailbox_quota_stats')
                                            ->label(RivoLang::label('Postfach-Quota-Statistiken erfassen', 'Collect Mailbox Quota Stats')),
                                        Toggle::make('ini.mail.overquota_notify_admin')
                                            ->label(RivoLang::label('Admin bei Postfach-Quota benachrichtigen', 'Notify admin on mail overquota')),
                                        Toggle::make('ini.mail.overquota_notify_client')
                                            ->label(RivoLang::label('Kunde bei Postfach-Quota benachrichtigen', 'Notify client on mail overquota')),
                                    ]),

                                Section::make(RivoLang::label('Spamfilter (Rspamd), DKIM & Sicherheit', 'Spamfilter (Rspamd), DKIM & Security'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.mail.content_filter')
                                            ->label('Content-Filter')
                                            ->options([
                                                'rspamd' => 'Rspamd (empfohlen)',
                                                'amavisd' => 'Amavisd (Legacy)',
                                            ]),
                                        Select::make('ini.mail.dkim_strength')
                                            ->label(RivoLang::label('DKIM-Schlüssellänge', 'DKIM Key Strength'))
                                            ->options([
                                                '2048' => '2048 Bit (empfohlen)',
                                                '4096' => '4096 Bit',
                                                '1024' => '1024 Bit (Legacy)',
                                            ]),
                                        TextInput::make('ini.mail.dkim_path')
                                            ->label('DKIM Schlüssel-Verzeichnis')
                                            ->placeholder('/var/lib/amavis/dkim'),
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
                                        TextInput::make('ini.mail.realtime_blackhole_list')
                                            ->label('RBL / DNSBL Listen')
                                            ->placeholder('zen.spamhaus.org'),
                                        Toggle::make('ini.mail.rspamd_dmarc_enforcement')
                                            ->label(RivoLang::label('Rspamd DMARC-Prüfung erzwingen', 'Enforce Rspamd DMARC')),
                                        Toggle::make('ini.mail.reject_sender_login_mismatch')
                                            ->label(RivoLang::label('Absender-/Login-Abweichung ablehnen', 'Reject sender/login mismatch')),
                                    ]),

                                Section::make(RivoLang::label('Ausgehender SMTP-Relayhost', 'Outbound SMTP Relayhost'))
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
                            ]),

                        Tab::make(RivoLang::label('DNS (BIND9)', 'DNS (BIND9)'))
                            ->icon(Heroicon::OutlinedGlobeEuropeAfrica)
                            ->schema([
                                Section::make(RivoLang::label('Lokaler BIND9-Nameserver ([dns])', 'Local BIND9 Nameserver ([dns])'))
                                    ->description(RivoLang::label('Relevant, wenn lokale BIND9-Zonen statt externem Cloudflare-DNS verwaltet werden.', 'Applies when managing local BIND9 zones instead of external Cloudflare DNS.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.dns.bind_user')
                                            ->label('BIND Benutzer')
                                            ->placeholder('bind'),
                                        TextInput::make('ini.dns.bind_group')
                                            ->label('BIND Gruppe')
                                            ->placeholder('bind'),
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
                                        Toggle::make('ini.dns.disable_bind_log')
                                            ->label(RivoLang::label('BIND-Logging deaktivieren', 'Disable BIND Logging'))
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Backup & Cron', 'Backup & Cron'))
                            ->icon(Heroicon::OutlinedArchiveBox)
                            ->schema([
                                Section::make(RivoLang::label('Lokale Backups ([server])', 'Local Backups ([server])'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.server.backup_dir')
                                            ->label('Backup-Verzeichnis')
                                            ->placeholder('/var/backup'),
                                        TextInput::make('ini.server.backup_tmp')
                                            ->label('Temporäres Backup-Verzeichnis')
                                            ->placeholder('/tmp'),
                                        Select::make('ini.server.backup_mode')
                                            ->label('Backup-Modus')
                                            ->options([
                                                'userzip' => 'Benutzer-ZIP (userzip)',
                                                'rootgz' => 'Root tar.gz (rootgz)',
                                            ]),
                                        TextInput::make('ini.server.backup_time')
                                            ->label(RivoLang::label('Backup-Uhrzeit (HH:MM)', 'Backup Time (HH:MM)'))
                                            ->placeholder('00:00'),
                                        TextInput::make('ini.server.sysbackup_copies')
                                            ->label(RivoLang::label('Anzahl System-Backups', 'System Backup Copies'))
                                            ->numeric()
                                            ->placeholder('3'),
                                        Toggle::make('ini.server.backup_dir_is_mount')
                                            ->label(RivoLang::label('Backup-Verzeichnis ist ein Mountpoint', 'Backup directory is a mount')),
                                        Toggle::make('ini.server.backup_delete')
                                            ->label(RivoLang::label('Backups beim Löschen der Domain entfernen', 'Delete backups on domain removal')),
                                        Toggle::make('ini.server.backup_mysqldump_single_transaction')
                                            ->label(RivoLang::label('mysqldump --single-transaction verwenden', 'Use mysqldump --single-transaction')),
                                    ]),

                                Section::make(RivoLang::label('Cron-Dienst ([cron])', 'Cron Service ([cron])'))
                                    ->compact()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('ini.cron.init_script')
                                            ->label('Cron Init-Script')
                                            ->placeholder('cron'),
                                        TextInput::make('ini.cron.crontab_dir')
                                            ->label('Crontab-Verzeichnis')
                                            ->placeholder('/etc/cron.d'),
                                        TextInput::make('ini.cron.wget')
                                            ->label('wget Pfad')
                                            ->placeholder('/usr/bin/wget'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Jailkit & Rescue', 'Jailkit & Rescue'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Section::make(RivoLang::label('Jailkit SSH-Chroot ([jailkit])', 'Jailkit SSH Chroot ([jailkit])'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.jailkit.jailkit_chroot_home')
                                            ->label('Chroot Home-Verzeichnis')
                                            ->placeholder('/home/[username]'),
                                        Select::make('ini.jailkit.jailkit_hardlinks')
                                            ->label('Hardlinks-Verhalten')
                                            ->options([
                                                'allow' => 'Erlauben (allow)',
                                                'yes' => 'Immer (yes)',
                                                'no' => 'Nein (no)',
                                            ]),
                                        Textarea::make('ini.jailkit.jailkit_chroot_app_sections')
                                            ->label('Chroot App-Sektionen')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                        Textarea::make('ini.jailkit.jailkit_chroot_app_programs')
                                            ->label('Chroot App-Programme')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        Textarea::make('ini.jailkit.jailkit_chroot_cron_programs')
                                            ->label('Chroot Cron-Programme')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Automatischer Dienst-Neustart ([rescue])', 'Automatic Service Rescue ([rescue])'))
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
                                        Toggle::make('ini.rescue.do_not_try_rescue_mongodb')
                                            ->label(RivoLang::label('MongoDB NICHT automatisch neu starten', 'Do NOT rescue MongoDB')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Experten (INI)', 'Expert (INI)'))
                            ->icon(Heroicon::OutlinedCodeBracket)
                            ->schema([
                                Section::make(RivoLang::label('Vollständige Server-Konfiguration (INI)', 'Raw Server Configuration (INI)'))
                                    ->description(RivoLang::label('Direktzugriff auf alle INI-Sektionen. Wenn du dieses Textfeld direkt änderst, hat es beim Speichern Vorrang vor den strukturierten Tabs.', 'Direct access to all INI sections. If you edit this textarea directly, your raw INI edits take precedence on save.'))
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
}
