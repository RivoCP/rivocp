<?php

namespace RivoCP\FileManager\Filament\Pages;

use App\Models\RivoUser;
use App\Models\Server;
use App\Models\WebDomain;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
use RivoCP\FileManager\Models\FileManagerInstance;
use RivoCP\FileManager\Services\FileManagerSsoService;

class WebFtpPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.web-ftp';

    public ?array $data = [];

    public bool $isAdmin = false;

    public bool $isInstalled = false;

    public ?string $activeUrl = null;

    public ?int $instanceId = null;

    /** @var array<int, array{domain_id: int, domain: string, active: bool, document_root: string}> */
    public array $websites = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Dateimanager (WebFTP)', 'File Manager (WebFTP)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Dateimanager (WebFTP)', 'File Manager (WebFTP)');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        /** @var RivoUser $user */
        $user = auth()->user();
        $this->isAdmin = $user->isAdmin();

        $instance = DbSchema::hasTable('rivo_filemanager_instances')
            ? FileManagerInstance::query()->orderBy('instance_id')->first()
            : null;

        if ($instance) {
            $this->isInstalled = $instance->active === 'y';
            $this->activeUrl = (string) $instance->public_url;
            $this->instanceId = (int) $instance->instance_id;
        }

        // Tenant-scoped list: clients strictly see ONLY their own websites
        $this->websites = WebDomain::query()
            ->where('type', 'vhost')
            ->orderBy('domain')
            ->get(['domain_id', 'domain', 'active', 'document_root'])
            ->map(fn (WebDomain $d): array => [
                'domain_id' => (int) $d->domain_id,
                'domain' => (string) $d->domain,
                'active' => strtolower((string) $d->active) === 'y',
                'document_root' => (string) ($d->document_root ?? ''),
            ])
            ->all();

        if (! $this->isAdmin) {
            return;
        }

        $defaultBaseDomain = $this->detectBaseDomain();
        $subdomain = 'webftp';
        $baseDomain = $defaultBaseDomain;
        $customUrl = '';

        if ($instance) {
            $host = strtolower((string) parse_url((string) $instance->public_url, PHP_URL_HOST));
            if ($host !== '' && str_contains($host, '.')) {
                [$sub, $rest] = explode('.', $host, 2);
                if ($rest !== '') {
                    $subdomain = $sub;
                    $baseDomain = $rest;
                } else {
                    $customUrl = (string) $instance->public_url;
                }
            } else {
                $customUrl = (string) $instance->public_url;
            }
        }

        $this->form->fill([
            'server_id' => (int) ($instance?->server_id ?? 1),
            'subdomain' => $subdomain,
            'base_domain' => $baseDomain,
            'custom_url' => $customUrl,
            'active' => $instance ? ($instance->active === 'y') : true,
            'sso_enabled' => $instance ? ($instance->sso_enabled === 'y') : true,
            'force_ssl' => $instance ? ($instance->force_ssl === 'y') : true,
            'max_upload_mb' => (int) ($instance?->max_upload_mb ?? 256),
            'sso_token_ttl' => (int) ($instance?->sso_token_ttl ?? 60),
            'blocked_extensions' => (string) ($instance?->blocked_extensions ?? 'exe,bat,cmd,com,msi,scr'),
            'allow_upload' => $instance ? ($instance->allow_upload === 'y') : true,
            'allow_download' => $instance ? ($instance->allow_download === 'y') : true,
            'allow_archive' => $instance ? ($instance->allow_archive === 'y') : true,
            'allow_chmod' => $instance ? ($instance->allow_chmod === 'y') : false,
            'ip_allowlist' => (string) ($instance?->ip_allowlist ?? ''),
            'install_path' => (string) ($instance?->install_path ?? '/var/www/rivocp-filemanager'),
            'base_chroot_path' => (string) ($instance?->base_chroot_path ?? '/var/www/clients'),
        ]);
    }

    /**
     * Launch an isolated, chrooted 1-click SSO WebFTP session strictly scoped to the selected website.
     */
    public function openWebsiteWebFtp(int $domainId): void
    {
        abort_unless(static::canAccess(), 403);

        /** @var RivoUser $user */
        $user = auth()->user();

        // Tenant global scope enforces that non-admin users can ONLY open their own websites
        $domain = WebDomain::query()
            ->where('domain_id', $domainId)
            ->where('type', 'vhost')
            ->first();

        if (! $domain) {
            Notification::make()
                ->title(RivoLang::label('Website nicht gefunden oder kein Zugriff', 'Website not found or access denied'))
                ->danger()
                ->send();

            return;
        }

        try {
            $sso = app(FileManagerSsoService::class)->issueForDomain($domain, $user, request()->ip());

            $this->js('window.open(' . json_encode($sso['launch_url'], JSON_UNESCAPED_SLASHES) . ", '_blank', 'noopener,noreferrer');");

            Notification::make()
                ->title(RivoLang::label("WebFTP für {$domain->domain} gestartet", "WebFTP launched for {$domain->domain}"))
                ->body(RivoLang::label('Isolierte Einmal-SSO-Sitzung (Chroot auf diese Website) im neuen Tab geöffnet.', 'Isolated single-use SSO session (chrooted to this website) opened in a new tab.'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title(RivoLang::label('WebFTP konnte nicht gestartet werden', 'Could not launch WebFTP'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('WebFtpAdminTabs')
                    ->vertical()
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'rivo-website-tabs'])
                    ->tabs([
                        Tab::make(RivoLang::label('Adresse & SSL', 'Address & SSL'))
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make(RivoLang::label('WebFTP Subdomain & Bereitstellung', 'WebFTP Subdomain & Deployment'))
                                    ->description(RivoLang::label('Standardmäßig unter webftp.<domain> — Subdomain, Basis-Domain oder eigene URL sind frei änderbar.', 'Defaults to webftp.<domain> — subdomain, base domain, or custom URL can be changed anytime.'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('preview_url')
                                            ->label(RivoLang::label('Ziel-Adresse', 'Target URL'))
                                            ->content(function (Get $get): HtmlString {
                                                $url = $this->resolvePublicUrl(
                                                    (string) ($get('subdomain') ?? 'webftp'),
                                                    (string) ($get('base_domain') ?? ''),
                                                    (string) ($get('custom_url') ?? ''),
                                                    (bool) ($get('force_ssl') ?? true),
                                                );

                                                return new HtmlString(
                                                    '<span class="inline-flex items-center gap-2 rounded-lg bg-primary-500/10 px-3 py-1.5 font-mono text-xs font-semibold text-primary-700 dark:text-primary-300">'
                                                    . '<i class="fa-solid fa-link"></i> ' . e($url)
                                                    . '</span>'
                                                );
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('subdomain')
                                            ->label(RivoLang::label('Subdomain-Präfix', 'Subdomain Prefix'))
                                            ->default('webftp')
                                            ->placeholder('webftp')
                                            ->live()
                                            ->maxLength(63),
                                        TextInput::make('base_domain')
                                            ->label(RivoLang::label('Basis-Domain', 'Base Domain'))
                                            ->placeholder('example.com')
                                            ->live()
                                            ->maxLength(255)
                                            ->required(),
                                        TextInput::make('custom_url')
                                            ->label(RivoLang::label('Eigene URL (optional)', 'Custom URL (optional)'))
                                            ->placeholder('https://files.example.com')
                                            ->url()
                                            ->live()
                                            ->maxLength(255),
                                        Select::make('server_id')
                                            ->label('Server-Node')
                                            ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('filemanager'))
                                            ->default(1)
                                            ->required(),
                                        Toggle::make('active')
                                            ->label(RivoLang::label('WebFTP aktiv', 'WebFTP active'))
                                            ->default(true),
                                        Toggle::make('sso_enabled')
                                            ->label(RivoLang::label('1-Klick-SSO pro Website aktiv', '1-Click per-website SSO'))
                                            ->default(true),
                                        Toggle::make('force_ssl')
                                            ->label(RivoLang::label('HTTPS / Let\'s Encrypt erzwingen', 'Force HTTPS / Let\'s Encrypt'))
                                            ->live()
                                            ->default(true),
                                    ]),
                            ]),

                        Tab::make(RivoLang::label('Sicherheit', 'Security'))
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Section::make(RivoLang::label('Upload-Limits & Berechtigungen', 'Upload Limits & Permissions'))
                                    ->compact()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('max_upload_mb')
                                            ->label(RivoLang::label('Max. Upload-Größe (MB)', 'Max Upload Size (MB)'))
                                            ->numeric()
                                            ->default(256)
                                            ->minValue(8)
                                            ->maxValue(4096),
                                        TextInput::make('sso_token_ttl')
                                            ->label(RivoLang::label('SSO-Token Gültigkeit (Sek.)', 'SSO Token TTL (sec)'))
                                            ->numeric()
                                            ->default(60)
                                            ->minValue(15)
                                            ->maxValue(300),
                                        TextInput::make('blocked_extensions')
                                            ->label(RivoLang::label('Gesperrte Dateiendungen', 'Blocked Extensions'))
                                            ->default('exe,bat,cmd,com,msi,scr')
                                            ->columnSpanFull(),
                                        Toggle::make('allow_upload')->label(RivoLang::label('Uploads & Bearbeiten', 'Allow Uploads & Editing')),
                                        Toggle::make('allow_download')->label(RivoLang::label('Downloads erlauben', 'Allow Downloads')),
                                        Toggle::make('allow_archive')->label(RivoLang::label('ZIP Packen & Entpacken', 'Allow ZIP Archive / Extract')),
                                        Toggle::make('allow_chmod')->label(RivoLang::label('chmod erlauben', 'Allow chmod')),
                                        Textarea::make('ip_allowlist')
                                            ->label(RivoLang::label('IP-Allowlist (optional, eine IP/CIDR pro Zeile)', 'IP Allowlist (optional)'))
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(RivoLang::label('Systempfade (Erweitert)', 'System Paths (Advanced)'))
                                    ->compact()
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('install_path')
                                            ->label(RivoLang::label('Installationspfad', 'Install Path'))
                                            ->default('/var/www/rivocp-filemanager'),
                                        TextInput::make('base_chroot_path')
                                            ->label('Chroot Basisverzeichnis')
                                            ->default('/var/www/clients'),
                                    ]),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless($this->isAdmin, 403);

        $state = $this->form->getState();
        $publicUrl = $this->resolvePublicUrl(
            (string) ($state['subdomain'] ?? 'webftp'),
            (string) ($state['base_domain'] ?? ''),
            (string) ($state['custom_url'] ?? ''),
            (bool) ($state['force_ssl'] ?? true),
        );

        $instance = FileManagerInstance::query()->orderBy('instance_id')->first() ?? new FileManagerInstance();
        $instance->fill([
            'server_id' => (int) ($state['server_id'] ?? 1),
            'name' => 'WebFTP (' . (parse_url($publicUrl, PHP_URL_HOST) ?: 'webftp') . ')',
            'public_url' => $publicUrl,
            'install_path' => (string) ($state['install_path'] ?: '/var/www/rivocp-filemanager'),
            'filegator_version' => (string) ($instance->filegator_version ?: '8.0.0'),
            'base_chroot_path' => (string) ($state['base_chroot_path'] ?: '/var/www/clients'),
            'sso_endpoint_path' => (string) ($instance->sso_endpoint_path ?: '/?r=/rivocp-sso'),
            'sso_enabled' => ! empty($state['sso_enabled']) ? 'y' : 'n',
            'sso_token_ttl' => (int) ($state['sso_token_ttl'] ?? 60),
            'max_upload_mb' => (int) ($state['max_upload_mb'] ?? 256),
            'blocked_extensions' => (string) ($state['blocked_extensions'] ?? ''),
            'allow_upload' => ! empty($state['allow_upload']) ? 'y' : 'n',
            'allow_download' => ! empty($state['allow_download']) ? 'y' : 'n',
            'allow_archive' => ! empty($state['allow_archive']) ? 'y' : 'n',
            'allow_chmod' => ! empty($state['allow_chmod']) ? 'y' : 'n',
            'ip_allowlist' => (string) ($state['ip_allowlist'] ?? ''),
            'force_ssl' => ! empty($state['force_ssl']) ? 'y' : 'n',
            'active' => ! empty($state['active']) ? 'y' : 'n',
        ]);
        $instance->save();

        if (DbSchema::hasTable('sys_datalog')) {
            DB::table('sys_datalog')->insert([
                'server_id' => (int) $instance->server_id,
                'dbtable' => 'rivo_filemanager_instances',
                'dbidx' => 'instance_id:' . $instance->instance_id,
                'action' => $this->instanceId ? 'u' : 'i',
                'tstamp' => time(),
                'user' => (string) (auth()->user()?->username ?? 'admin'),
                'data' => serialize(['old' => [], 'new' => $instance->toArray()]),
                'status' => 'pending',
                'error' => '',
            ]);
        }

        $this->isInstalled = $instance->active === 'y';
        $this->activeUrl = (string) $instance->public_url;
        $this->instanceId = (int) $instance->instance_id;

        Notification::make()
            ->title(RivoLang::label('WebFTP gespeichert', 'WebFTP saved'))
            ->body(RivoLang::label("Adresse: {$publicUrl}", "URL: {$publicUrl}"))
            ->success()
            ->send();
    }

    public function rotateSecret(): void
    {
        abort_unless($this->isAdmin, 403);

        $instance = FileManagerInstance::query()->orderBy('instance_id')->first();
        if (! $instance) {
            return;
        }

        $instance->rotateSecret();

        Notification::make()
            ->title(RivoLang::label('SSO-Secret rotiert', 'SSO secret rotated'))
            ->success()
            ->send();
    }

    private function resolvePublicUrl(string $subdomain, string $baseDomain, string $customUrl, bool $forceSsl): string
    {
        $custom = trim($customUrl);
        if ($custom !== '') {
            return rtrim($custom, '/');
        }

        $sub = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($subdomain))) ?: 'webftp';
        $base = strtolower(trim($baseDomain, " .\t\n\r"));
        if ($base === '') {
            $base = 'example.com';
        }
        $scheme = $forceSsl ? 'https' : 'http';

        return "{$scheme}://{$sub}.{$base}";
    }

    private function detectBaseDomain(): string
    {
        try {
            $serverName = (string) (Server::query()->orderBy('server_id')->value('server_name') ?? '');
            if ($serverName === '') {
                $serverName = (string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?? '');
            }
            $parts = array_values(array_filter(explode('.', strtolower(trim($serverName)))));
            if (count($parts) >= 2) {
                return implode('.', array_slice($parts, -2));
            }
        } catch (\Throwable) {
            // Fallback below
        }

        return 'example.com';
    }
}
