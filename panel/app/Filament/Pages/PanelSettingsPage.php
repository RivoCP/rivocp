<?php

namespace App\Filament\Pages;

use App\Models\Server;
use App\Support\RivoLang;
use App\Support\ServerConfigIni;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;

class PanelSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.panel-settings';

    public ?array $data = [];

    public string $originalRawIni = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Panel- & Präfix-Einstellungen', 'Panel & Prefix Settings');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Globale Panel- & Präfix-Einstellungen', 'Global Panel & Prefix Settings');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $raw = '';
        if (DbSchema::hasTable('sys_ini')) {
            $raw = (string) (DB::table('sys_ini')->where('sysini_id', 1)->value('config') ?? '');
        }
        $this->originalRawIni = $raw;

        $this->form->fill([
            'ini' => ServerConfigIni::toFormState($raw),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $serverOptions = Server::query()->where('active', 1)->orderBy('server_id')->pluck('server_name', 'server_id')->all();

        return $schema
            ->components([
                Tabs::make('PanelSettingsTabs')
                    ->vertical()
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'rivo-website-tabs'])
                    ->tabs([
                        Tab::make(RivoLang::label('Präfixe & Nummern', 'Prefixes & IDs'))
                            ->icon(Heroicon::OutlinedTag)
                            ->schema([
                                Section::make(RivoLang::label('Benennungs-Präfixe (Datenbank, FTP, Shell, WebDAV)', 'Naming Prefixes (Database, FTP, Shell, WebDAV)'))
                                    ->description(RivoLang::label('Verfügbare Platzhalter: [CLIENTID], [CLIENTNAME], [DOMAINID]. Leer lassen für keine automatischen Präfixe.', 'Available placeholders: [CLIENTID], [CLIENTNAME], [DOMAINID]. Leave blank for no automatic prefix.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.sites.dbname_prefix')
                                            ->label(RivoLang::label('Datenbankname-Präfix', 'Database Name Prefix'))
                                            ->placeholder('c[CLIENTID]'),
                                        TextInput::make('ini.sites.dbuser_prefix')
                                            ->label(RivoLang::label('Datenbank-Benutzer-Präfix', 'Database User Prefix'))
                                            ->placeholder('c[CLIENTID]'),
                                        TextInput::make('ini.sites.ftpuser_prefix')
                                            ->label(RivoLang::label('FTP-Benutzer-Präfix', 'FTP User Prefix'))
                                            ->placeholder('[CLIENTNAME]'),
                                        TextInput::make('ini.sites.shelluser_prefix')
                                            ->label(RivoLang::label('Shell-/SSH-Benutzer-Präfix', 'Shell / SSH User Prefix'))
                                            ->placeholder('[CLIENTNAME]'),
                                        TextInput::make('ini.sites.webdavuser_prefix')
                                            ->label(RivoLang::label('WebDAV-Benutzer-Präfix', 'WebDAV User Prefix'))
                                            ->placeholder('[CLIENTNAME]'),
                                    ]),

                                Section::make(RivoLang::label('Kundennummern-Schema', 'Customer Numbering'))
                                    ->description(RivoLang::label('Automatische Kundennummern-Vergabe beim Anlegen neuer Kunden.', 'Automatic customer numbering when creating new clients.'))
                                    ->compact()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('ini.misc.customer_no_template')
                                            ->label(RivoLang::label('Kundennummer-Vorlage', 'Customer No. Template'))
                                            ->placeholder('C[CUSTOMER_NO]'),
                                        TextInput::make('ini.misc.customer_no_start')
                                            ->label(RivoLang::label('Startwert', 'Start Value'))
                                            ->numeric()
                                            ->placeholder('1'),
                                        TextInput::make('ini.misc.customer_no_counter')
                                            ->label(RivoLang::label('Aktueller Zähler', 'Current Counter'))
                                            ->numeric()
                                            ->placeholder('0'),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Hosting & URLs', 'Hosting & URLs'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make(RivoLang::label('Verknüpfte Web-Apps & Links', 'Linked Web Apps & URLs'))
                                    ->description(RivoLang::label('Platzhalter [SERVERNAME] wird automatisch durch den Server-Hostnamen ersetzt.', 'Placeholder [SERVERNAME] is replaced with the server hostname.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.sites.phpmyadmin_url')
                                            ->label('phpMyAdmin URL')
                                            ->placeholder('https://[SERVERNAME]:8080/phpmyadmin'),
                                        TextInput::make('ini.sites.webftp_url')
                                            ->label('WebFTP URL')
                                            ->placeholder('https://webftp.example.com'),
                                        TextInput::make('ini.mail.webmail_url')
                                            ->label('Webmail URL (SnappyMail)')
                                            ->placeholder('https://[SERVERNAME]:8080/webmail'),
                                        Toggle::make('ini.sites.dblist_phpmyadmin_link')
                                            ->label(RivoLang::label('phpMyAdmin-Link in Datenbankliste anzeigen', 'Show phpMyAdmin link in DB list')),
                                        Toggle::make('ini.mail.mailboxlist_webmail_link')
                                            ->label(RivoLang::label('Webmail-Link in Postfachliste anzeigen', 'Show Webmail link in mailbox list')),
                                    ]),

                                Section::make(RivoLang::label('Hosting-Verhalten & Quotas', 'Hosting Behavior & Quotas'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('ini.sites.client_protection')
                                            ->label(RivoLang::label('Kundenschutz (Admin-Einstellungen sperren)', 'Client Protection')),
                                        Toggle::make('ini.sites.backups_include_into_web_quota')
                                            ->label(RivoLang::label('Backups auf Web-Quota anrechnen', 'Include backups in web quota')),
                                        Toggle::make('ini.sites.le_caa_autocreate_options')
                                            ->label(RivoLang::label('Let\'s Encrypt CAA-Optionen anzeigen', 'Show Let\'s Encrypt CAA options')),
                                        Toggle::make('ini.sites.reseller_can_use_options')
                                            ->label(RivoLang::label('Reseller dürfen Website-Optionen bearbeiten', 'Allow resellers to edit site options')),
                                        Toggle::make('ini.sites.vhost_subdomains')
                                            ->label(RivoLang::label('Eigene VHost-Subdomains erlauben', 'Enable VHost subdomains')),
                                        Toggle::make('ini.sites.vhost_aliasdomains')
                                            ->label(RivoLang::label('Eigene VHost-Aliasdomains erlauben', 'Enable VHost aliasdomains')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('E-Mail & SMTP', 'Mail & SMTP'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->schema([
                                Section::make(RivoLang::label('Postfach-Optionen & System-SMTP', 'Mailbox Options & System SMTP'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('ini.mail.enable_custom_login')
                                            ->label(RivoLang::label('Benutzerdefinierte Mail-Logins erlauben', 'Allow custom mail logins')),
                                        Toggle::make('ini.mail.enable_welcome_mail')
                                            ->label(RivoLang::label('Willkommens-E-Mail an neue Postfächer senden', 'Send welcome mail to new mailboxes')),
                                        Toggle::make('ini.mail.show_per_domain_relay_options')
                                            ->label(RivoLang::label('Relay-Optionen pro E-Mail-Domain anzeigen', 'Show per-domain relay options')),
                                        Toggle::make('ini.mail.mailbox_show_autoresponder_tab')
                                            ->label(RivoLang::label('Autoresponder-Tab anzeigen', 'Show Autoresponder tab')),
                                        Toggle::make('ini.mail.mailbox_show_mail_filter_tab')
                                            ->label(RivoLang::label('Mailfilter-Tab anzeigen', 'Show Mail Filter tab')),
                                        Toggle::make('ini.mail.smtp_enabled')
                                            ->label(RivoLang::label('SMTP für System-E-Mails nutzen', 'Use SMTP for system emails')),
                                        TextInput::make('ini.mail.smtp_host')
                                            ->label('System-SMTP Host')
                                            ->placeholder('localhost'),
                                        Toggle::make('ini.mail.smtp_accept_invalid_cert')
                                            ->label(RivoLang::label('Selbstsignierte SMTP-Zertifikate akzeptieren', 'Accept self-signed SMTP certs')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Sicherheit & Wartung', 'Security & Maintenance'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Section::make(RivoLang::label('Passwort- & Session-Richtlinien', 'Password & Session Policies'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.misc.min_password_length')
                                            ->label(RivoLang::label('Minimale Passwortlänge', 'Minimum Password Length'))
                                            ->numeric()
                                            ->default(8),
                                        Select::make('ini.misc.min_password_strength')
                                            ->label(RivoLang::label('Minimale Passwortstärke', 'Minimum Password Strength'))
                                            ->options([
                                                '1' => 'Sehr schwach (1)',
                                                '2' => 'Schwach (2)',
                                                '3' => 'Mittel (3 — empfohlen)',
                                                '4' => 'Stark (4)',
                                                '5' => 'Sehr stark (5)',
                                            ]),
                                        TextInput::make('ini.misc.force_password_change_days')
                                            ->label(RivoLang::label('Passwortwechsel erzwingen nach (Tagen, 0 = aus)', 'Force Password Change (Days, 0 = off)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        TextInput::make('ini.misc.session_timeout')
                                            ->label(RivoLang::label('Session-Timeout (Minuten, 0 = Standard)', 'Session Timeout (Minutes, 0 = default)'))
                                            ->numeric()
                                            ->placeholder('0'),
                                        Toggle::make('ini.misc.session_allow_endless')
                                            ->label(RivoLang::label('Dauerhafte Sessions erlauben', 'Allow endless sessions'))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Branding & Wartungsmodus', 'Branding & Maintenance Mode'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('ini.misc.company_name')
                                            ->label(RivoLang::label('Firmenname / Panel-Titel', 'Company Name / Panel Title')),
                                        TextInput::make('ini.misc.custom_login_link')
                                            ->label(RivoLang::label('Eigener Login-Link (optional)', 'Custom Login Link (optional)')),
                                        Textarea::make('ini.misc.custom_login_text')
                                            ->label(RivoLang::label('Hinweis-Text auf der Login-Seite', 'Custom Login Page Notice'))
                                            ->rows(2)
                                            ->columnSpanFull(),
                                        Toggle::make('ini.misc.maintenance_mode')
                                            ->label(RivoLang::label('Wartungsmodus aktivieren', 'Enable Maintenance Mode')),
                                        TextInput::make('ini.misc.maintenance_mode_exclude_ips')
                                            ->label(RivoLang::label('Ausgenommene IPs (kommagetrennt)', 'Excluded IPs (comma-separated)')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('DNS & Domains', 'DNS & Domains'))
                            ->icon(Heroicon::OutlinedGlobeEuropeAfrica)
                            ->schema([
                                Section::make(RivoLang::label('Standard-DNS-Server & Domain-Modul', 'Default DNS Servers & Domain Module'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Select::make('ini.dns.default_dnsserver')
                                            ->label(RivoLang::label('Standard DNS-Server', 'Default DNS Server'))
                                            ->options($serverOptions),
                                        Select::make('ini.dns.default_slave_dnsserver')
                                            ->label(RivoLang::label('Standard Slave DNS-Server', 'Default Slave DNS Server'))
                                            ->options(['0' => RivoLang::label('Keiner', 'None')] + $serverOptions),
                                        Toggle::make('ini.dns.dns_show_zoneexport')
                                            ->label(RivoLang::label('Zonen-Export-Button anzeigen', 'Show Zone Export button')),
                                        Toggle::make('ini.domains.use_domain_module')
                                            ->label(RivoLang::label('Domain-Modul erzwingen (Kunden wählen nur freigegebene Domains)', 'Enforce Domain Module')),
                                    ]),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $ini = is_array($state['ini'] ?? null) ? $state['ini'] : [];

        $merged = ServerConfigIni::merge($this->originalRawIni, $ini);

        if (DbSchema::hasTable('sys_ini')) {
            $exists = DB::table('sys_ini')->where('sysini_id', 1)->exists();
            if ($exists) {
                DB::table('sys_ini')->where('sysini_id', 1)->update(['config' => $merged]);
            } else {
                DB::table('sys_ini')->insert(['sysini_id' => 1, 'config' => $merged]);
            }
        }

        $this->originalRawIni = $merged;

        Notification::make()
            ->title(RivoLang::label('Panel-Einstellungen gespeichert', 'Panel settings saved'))
            ->body(RivoLang::label('Präfixe, Passwort-Richtlinien und globale Defaults wurden in sys_ini übernommen.', 'Prefixes, password policies, and global defaults have been saved to sys_ini.'))
            ->success()
            ->send();
    }
}
