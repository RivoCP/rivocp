<?php

namespace App\Filament\Pages;

use App\Livewire\BackupTargetsManager;
use App\Livewire\NotificationChannelsManager;
use App\Services\ModuleRegistry;
use App\Support\CustomerNumberGenerator;
use App\Support\RivoLang;
use App\Support\ServerConfigIni;
use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;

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

        $iniState = ServerConfigIni::toFormState($raw);
        $tpl = trim((string) ($iniState['misc']['customer_no_template'] ?? 'C[CUSTOMER_NO]'));
        $presetKeys = array_keys(CustomerNumberGenerator::presets());

        $this->form->fill([
            'customer_no_preset' => in_array($tpl, $presetKeys, true) ? $tpl : 'custom',
            'ini' => $iniState,
        ]);
    }

    public function form(Schema $schema): Schema
    {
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
                                Section::make(RivoLang::label('Benennungs-Präfixe (Datenbank, FTP, Shell)', 'Naming Prefixes (Database, FTP, Shell)'))
                                    ->description(RivoLang::label('Verfügbare Platzhalter: [CLIENTID], [CLIENTNAME], [DOMAINID]. Leer lassen, wenn keine automatischen Präfixe gewünscht sind.', 'Available placeholders: [CLIENTID], [CLIENTNAME], [DOMAINID]. Leave blank for no automatic prefixes.'))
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
                                    ]),

                                Section::make(RivoLang::label('Kundennummern-Schema', 'Customer Numbering'))
                                    ->description(RivoLang::label(
                                        'Automatische Kundennummern-Vergabe beim Anlegen neuer Kunden. Wähle ein modernes Format-Preset oder passe die Vorlage frei an.',
                                        'Automatic customer numbering when creating new clients. Choose a modern format preset or customize the template freely.'
                                    ))
                                    ->compact()
                                    ->columns(3)
                                    ->schema([
                                        Select::make('customer_no_preset')
                                            ->label(RivoLang::label('Format-Vorlage (Preset)', 'Format Preset'))
                                            ->options(fn (): array => CustomerNumberGenerator::presets())
                                            ->live()
                                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                                if ($state !== null && $state !== '' && $state !== 'custom') {
                                                    $set('ini.misc.customer_no_template', $state);
                                                    if ($state === 'KD-[CUSTOMER_NO:5]') {
                                                        $set('ini.misc.customer_no_start', '10001');
                                                    }
                                                }
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('ini.misc.customer_no_template')
                                            ->label(RivoLang::label('Kundennummer-Vorlage', 'Customer No. Template'))
                                            ->placeholder(CustomerNumberGenerator::DEFAULT_TEMPLATE)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                                $presets = array_keys(CustomerNumberGenerator::presets());
                                                $set('customer_no_preset', in_array((string) $state, $presets, true) ? (string) $state : 'custom');
                                            })
                                            ->helperText(RivoLang::label(
                                                'Platzhalter: [YEAR], [YY], [MONTH], [CUSTOMER_NO], [CUSTOMER_NO:4]',
                                                'Placeholders: [YEAR], [YY], [MONTH], [CUSTOMER_NO], [CUSTOMER_NO:4]'
                                            )),
                                        TextInput::make('ini.misc.customer_no_start')
                                            ->label(RivoLang::label('Startwert', 'Start Value'))
                                            ->numeric()
                                            ->minValue(1)
                                            ->live(onBlur: true)
                                            ->placeholder('1')
                                            ->helperText(RivoLang::label('z. B. 1 oder 10001', 'e.g. 1 or 10001')),
                                        TextInput::make('ini.misc.customer_no_counter')
                                            ->label(RivoLang::label('Aktueller Zähler', 'Current Counter'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->live(onBlur: true)
                                            ->placeholder('0')
                                            ->helperText(RivoLang::label('Zuletzt vergebene Nummer', 'Last issued number')),
                                        Placeholder::make('customer_no_preview')
                                            ->label(RivoLang::label('Live-Vorschau der nächsten Kundennummern', 'Live Preview of Next Customer Numbers'))
                                            ->columnSpanFull()
                                            ->content(function (Get $get): HtmlString {
                                                $tpl = trim((string) ($get('ini.misc.customer_no_template') ?? CustomerNumberGenerator::DEFAULT_TEMPLATE));
                                                $start = max(1, (int) ($get('ini.misc.customer_no_start') ?? 1));
                                                $counter = max(0, (int) ($get('ini.misc.customer_no_counter') ?? 0));
                                                $samples = CustomerNumberGenerator::preview($tpl, $start, $counter, 3);

                                                $badges = '<span style="font-size:12px;font-weight:600;color:#64748b;margin-right:2px;">'
                                                    . e(RivoLang::label('Nächste:', 'Next:'))
                                                    . '</span>';
                                                foreach ($samples as $idx => $sample) {
                                                    $isFirst = $idx === 0;
                                                    $style = $isFirst
                                                        ? 'background:rgba(16,185,129,0.14);color:#047857;border:1px solid rgba(16,185,129,0.38);font-weight:700;'
                                                        : 'background:rgba(148,163,184,0.12);color:#475569;border:1px solid rgba(148,163,184,0.28);font-weight:600;';
                                                    $badges .= '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:8px;font-family:ui-monospace,monospace;font-size:12.5px;' . $style . '">'
                                                        . e($sample)
                                                        . '</span>';
                                                }

                                                return new HtmlString(
                                                    '<div style="display:inline-flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;border:1px solid rgba(148,163,184,0.24);background:rgba(148,163,184,0.06);">'
                                                    . $badges
                                                    . '</div>'
                                                );
                                            }),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Hosting-Richtlinien', 'Hosting Policies'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make(RivoLang::label('Mandanten-, Quota- & Mail-Richtlinien', 'Tenant, Quota & Mail Policies'))
                                    ->description(RivoLang::label('Globale Vorgaben für Kunden, Reseller und neue Postfächer. Server-, DNS- und SMTP-Einstellungen findest du unter System → Server & Konfiguration.', 'Global defaults for clients, resellers, and new mailboxes. Server, DNS, and SMTP settings live under System → Server & Configuration.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('ini.sites.client_protection')
                                            ->label(RivoLang::label('Kundenschutz (Admin-Einstellungen sperren)', 'Client Protection (lock admin settings)')),
                                        Toggle::make('ini.sites.backups_include_into_web_quota')
                                            ->label(RivoLang::label('Backups auf Web-Quota anrechnen', 'Include backups in web quota')),
                                        Toggle::make('ini.sites.reseller_can_use_options')
                                            ->label(RivoLang::label('Reseller dürfen erweiterte Website-Optionen bearbeiten', 'Allow resellers to edit advanced site options')),
                                        Toggle::make('ini.mail.enable_custom_login')
                                            ->label(RivoLang::label('Benutzerdefinierte Mail-Logins erlauben', 'Allow custom mail logins')),
                                        Toggle::make('ini.mail.enable_welcome_mail')
                                            ->label(RivoLang::label('Willkommens-E-Mail an neue Postfächer senden', 'Send welcome mail to new mailboxes')),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Sicherheit & Branding', 'Security & Branding'))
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

                        Tab::make(RivoLang::label('Benachrichtigungen & Alerts', 'Alerts & Notifications'))
                            ->icon(Heroicon::OutlinedBellAlert)
                            ->visible(fn (): bool => app(ModuleRegistry::class)->isEnabled('notifications'))
                            ->schema([
                                Livewire::make(NotificationChannelsManager::class)
                                    ->key('panel-settings-notifications'),
                            ]),

                        Tab::make(RivoLang::label('Backup-Speicherziele', 'Backup Storage Targets'))
                            ->icon(Heroicon::OutlinedCloudArrowUp)
                            ->visible(fn (): bool => app(ModuleRegistry::class)->isEnabled('backups'))
                            ->schema([
                                Livewire::make(BackupTargetsManager::class)
                                    ->key('panel-settings-backup-targets'),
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
            ->body(RivoLang::label('Präfixe, Richtlinien und globale Defaults wurden in sys_ini übernommen.', 'Prefixes, policies, and global defaults have been saved to sys_ini.'))
            ->success()
            ->send();
    }
}
