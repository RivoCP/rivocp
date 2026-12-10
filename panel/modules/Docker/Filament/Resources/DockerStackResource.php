<?php

namespace RivoCP\Docker\Filament\Resources;

use App\Livewire\DockerStackBackupsManager;
use App\Livewire\DockerStackContainersManager;
use App\Livewire\DockerStackCronsManager;
use App\Livewire\DockerStackDeploymentsManager;
use App\Livewire\GitDeployTargetManager;
use App\Models\DockerStack;
use App\Services\DatalogService;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
use RivoCP\Docker\Filament\Resources\Pages\CreateDockerStack;
use RivoCP\Docker\Filament\Resources\Pages\EditDockerStack;
use RivoCP\Docker\Filament\Resources\Pages\ListDockerStacks;
use RivoCP\Docker\Services\DockerComposeSecurityChecker;
use RivoCP\Docker\Services\DockerTemplateCatalog;

class DockerStackResource extends Resource
{
    protected static ?string $model = DockerStack::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('docker');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Docker & Compose', 'Docker & Compose');
    }

    public static function getModelLabel(): string
    {
        return RivoLang::label('Docker-Stack', 'Docker Stack');
    }

    public static function getPluralModelLabel(): string
    {
        return RivoLang::label('Docker-Stacks', 'Docker Stacks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('DockerStack')
                ->vertical()
                ->columnSpanFull()
                ->extraAttributes(['class' => 'rivo-website-tabs'])
                ->tabs([
                    Tab::make(RivoLang::label('Stack & Routing', 'Stack & Routing'))
                        ->icon(Heroicon::OutlinedCube)
                        ->schema([
                            Section::make(RivoLang::label('App-Vorlage & Basis', 'App Template & Basics'))
                                ->description(RivoLang::label(
                                    'Wähle eine von 14 kuratierten 1-Klick-Vorlagen (mit automatisch generierten Secrets & freiem Port) oder konfiguriere deinen eigenen Stack.',
                                    'Choose from 14 curated 1-click templates (with auto-generated secrets & conflict-free port) or configure a custom stack.'
                                ))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('app_template')
                                        ->label(RivoLang::label('1-Klick App-Katalog (14 Vorlagen)', '1-Click App Catalog (14 Templates)'))
                                        ->placeholder(RivoLang::label('Benutzerdefiniertes compose.yaml', 'Custom compose.yaml'))
                                        ->options(DockerTemplateCatalog::groupedOptions())
                                        ->searchable()
                                        ->live()
                                        ->dehydrated(false)
                                        ->visibleOn('create')
                                        ->afterStateUpdated(function (?string $state, Set $set): void {
                                            if ($state === null || $state === '') {
                                                return;
                                            }
                                            $tpl = DockerTemplateCatalog::instantiate($state);
                                            if (! is_array($tpl)) {
                                                return;
                                            }
                                            $set('stack_name', $tpl['stack_name']);
                                            $set('internal_port', $tpl['port']);
                                            $set('memory_limit', $tpl['memory']);
                                            $set('compose_yaml', $tpl['compose']);
                                            $set('env_vars_plain', $tpl['env']);
                                        })
                                        ->columnSpanFull(),
                                    Select::make('server_id')
                                        ->label('Docker Node')
                                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                                        ->default(1)
                                        ->required(),
                                    TextInput::make('stack_name')
                                        ->label('Stack-Name (Slug)')
                                        ->regex('/^[a-z][a-z0-9_-]{1,31}$/')
                                        ->placeholder('uptime-kuma')
                                        ->required(),
                                    TextInput::make('domain')
                                        ->label('Domain (optional)')
                                        ->placeholder('status.example.com'),
                                    Select::make('proxy_mode')
                                        ->label('Reverse Proxy Modus')
                                        ->options([
                                            'nginx' => 'NGINX (HTTP/2+3 + WebSocket — Empfohlen)',
                                            'caddy' => 'Caddy (Auto-HTTPS & HTTP/3 QUIC)',
                                            'traefik' => 'Traefik v3 (Docker-Labels + ACME)',
                                            'none' => 'Kein Proxy (nur interner Container)',
                                        ])
                                        ->default('nginx')
                                        ->live()
                                        ->required(),
                                    TextInput::make('internal_port')
                                        ->label('Host-Port (127.0.0.1)')
                                        ->numeric()
                                        ->minValue(1024)
                                        ->maxValue(65535)
                                        ->default(fn (): int => DockerTemplateCatalog::allocateFreePort(8120))
                                        ->required(),
                                    Select::make('ssl_enabled')
                                        ->label('SSL / Let\'s Encrypt')
                                        ->options(['y' => 'Aktiviert', 'n' => 'Deaktiviert'])
                                        ->default('y'),
                                    TextInput::make('cpu_limit')->label('CPU Limit')->default('1.0'),
                                    TextInput::make('memory_limit')->label('RAM Limit')->default('512m'),
                                    Select::make('desired_state')
                                        ->label('Ziel-Zustand')
                                        ->options(['running' => 'Running', 'stopped' => 'Stopped'])
                                        ->default('running')
                                        ->required(),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Compose & .env', 'Compose & .env'))
                        ->icon(Heroicon::OutlinedCodeBracket)
                        ->schema([
                            Section::make('docker compose.yaml & Sicherheits-Check')
                                ->compact()
                                ->schema([
                                    TextInput::make('compose_import_url')
                                        ->label(RivoLang::label('Offizielle Compose-URL importieren (GitHub / HTTPS)', 'Import Official Compose URL (GitHub / HTTPS)'))
                                        ->placeholder('https://github.com/owner/repo/blob/main/docker-compose.yml')
                                        ->helperText(RivoLang::label(
                                            'Lädt eine offizielle docker-compose.yml direkt per HTTPS (inkl. SSRF-Schutz) und prüft sie automatisch im Sicherheits-Check.',
                                            'Fetches an official docker-compose.yml over HTTPS (with SSRF protection) and runs the security check automatically.'
                                        ))
                                        ->dehydrated(false)
                                        ->suffixAction(
                                            Action::make('import_compose_url')
                                                ->label(RivoLang::label('Importieren', 'Import'))
                                                ->icon(Heroicon::OutlinedArrowDownTray)
                                                ->action(function (?string $state, Set $set): void {
                                                    $res = DockerTemplateCatalog::importComposeFromUrl((string) ($state ?? ''));
                                                    if (! ($res['ok'] ?? false)) {
                                                        Notification::make()
                                                            ->title('Compose-Import fehlgeschlagen')
                                                            ->body((string) ($res['error'] ?? 'Unbekannter Fehler'))
                                                            ->danger()
                                                            ->send();

                                                        return;
                                                    }
                                                    $set('compose_yaml', $res['yaml']);
                                                    Notification::make()
                                                        ->title('compose.yaml erfolgreich importiert')
                                                        ->body('Bitte Ports (127.0.0.1) und .env-Variablen im Sicherheits-Check prüfen.')
                                                        ->success()
                                                        ->send();
                                                })
                                        )
                                        ->columnSpanFull(),
                                    Placeholder::make('compose_security_check')
                                        ->label('')
                                        ->content(function (Get $get): HtmlString {
                                            $findings = DockerComposeSecurityChecker::analyze(
                                                (string) ($get('compose_yaml') ?? ''),
                                                (string) ($get('proxy_mode') ?? 'nginx')
                                            );
                                            if (empty($findings)) {
                                                return new HtmlString(
                                                    '<div style="padding:8px 12px;border-radius:8px;border:1px solid rgba(16,185,129,0.35);background:rgba(16,185,129,0.08);font-size:12px;color:#047857;">'
                                                    . '<i class="fa-solid fa-shield-check"></i> <strong>Compose-Check bestanden:</strong> Keine kritischen Sicherheits- oder Syntaxprobleme erkannt.'
                                                    . '</div>'
                                                );
                                            }
                                            $items = '';
                                            foreach ($findings as $f) {
                                                $col = $f['level'] === 'danger' ? '#dc2626' : '#b45309';
                                                $items .= '<li style="color:' . $col . ';">• ' . e($f['message']) . '</li>';
                                            }

                                            return new HtmlString(
                                                '<div style="padding:8px 12px;border-radius:8px;border:1px solid rgba(245,158,11,0.45);background:rgba(245,158,11,0.08);font-size:12px;">'
                                                . '<strong>Sicherheits- &amp; Syntax-Hinweise:</strong><ul style="margin:4px 0 0 0;padding-left:14px;">' . $items . '</ul></div>'
                                            );
                                        }),
                                    Textarea::make('compose_yaml')
                                        ->label('compose.yaml')
                                        ->rows(14)
                                        ->live(debounce: 500)
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->default("services:\n  app:\n    image: nginx:alpine\n    restart: unless-stopped\n    ports:\n      - \"127.0.0.1:8120:80\"\n")
                                        ->required()
                                        ->columnSpanFull(),
                                    Textarea::make('env_vars_plain')
                                        ->label(RivoLang::label('Umgebungsvariablen (.env — AES-256 verschlüsselt)', 'Environment Variables (.env — AES-256 encrypted)'))
                                        ->rows(6)
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->placeholder("KEY=value\nSECRET=...")
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function (Textarea $component, ?DockerStack $record): void {
                                            if ($record) {
                                                $component->state($record->getDecryptedEnvVars());
                                            }
                                        })
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Container & Logs', 'Containers & Logs'))
                        ->icon(Heroicon::OutlinedCommandLine)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                DockerStackContainersManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('docker-stack-containers-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Deployments', 'Deployments'))
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                DockerStackDeploymentsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('docker-stack-deployments-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Geplante Aufgaben', 'Scheduled Tasks'))
                        ->icon(Heroicon::OutlinedClock)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                DockerStackCronsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('docker-stack-crons-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Backups', 'Backups'))
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                DockerStackBackupsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('docker-stack-backups-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Git Auto-Deploy', 'Git Auto-Deploy'))
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->schema([
                            Section::make('Git Repository & Webhook (GitHub · GitLab · Gitea)')
                                ->description('Automatisches Re-Deployment bei Git-Push per HMAC-SHA256 signiertem Webhook.')
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    TextInput::make('git_repo')
                                        ->label('Git Repository URL (optional)')
                                        ->url()
                                        ->live(onBlur: true)
                                        ->placeholder('https://github.com/org/my-docker-app.git')
                                        ->columnSpanFull(),
                                    TextInput::make('git_branch')
                                        ->label('Branch')
                                        ->default('main'),
                                    TextInput::make('compose_path')
                                        ->label('Compose-Datei im Repo')
                                        ->default('compose.yaml'),
                                    Placeholder::make('webhook_info')
                                        ->label('Webhook-Endpunkt & Secret')
                                        ->visibleOn('edit')
                                        ->columnSpanFull()
                                        ->content(function (?DockerStack $record): HtmlString {
                                            if (! $record instanceof DockerStack) {
                                                return new HtmlString('');
                                            }
                                            $url = url('/api/v1/webhooks/github/docker/' . $record->stack_name);
                                            $secret = $record->getDecryptedWebhookSecret() ?: 'Wird beim Speichern / Generieren erstellt';

                                            return new HtmlString(
                                                '<div style="padding:10px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.28);font-size:12px;display:flex;flex-direction:column;gap:4px;">'
                                                . '<div><strong>Payload URL:</strong> <code style="font-family:monospace;">' . e($url) . '</code></div>'
                                                . '<div><strong>Header:</strong> <code style="font-family:monospace;">X-Hub-Signature-256</code></div>'
                                                . '<div><strong>Secret:</strong> <code style="font-family:monospace;">' . e($secret) . '</code></div>'
                                                . '</div>'
                                            );
                                        }),
                                ]),
                            Livewire::make(
                                GitDeployTargetManager::class,
                                fn ($record): array => [
                                    'targetType' => 'docker_stack',
                                    'targetId' => (int) ($record?->id ?? 0),
                                    'targetLabel' => (string) ($record?->stack_name ?? ''),
                                    'serverId' => (int) ($record?->server_id ?? 1),
                                ]
                            )
                                ->key('docker-stack-git-deploy-manager')
                                ->visible(fn ($record): bool => $record !== null && app(ModuleRegistry::class)->isEnabled('github')),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('stack_name')
                    ->label('Stack')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('domain')
                    ->label('Domain')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('proxy_mode')
                    ->label('Proxy')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'traefik' => 'info',
                        'caddy' => 'primary',
                        'nginx' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('internal_port')
                    ->label('Port')
                    ->fontFamily('mono'),
                TextColumn::make('memory_limit')
                    ->label('RAM'),
                TextColumn::make('desired_state')
                    ->label('Zustand')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'running' ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('toggle_state')
                    ->icon(fn (DockerStack $record) => $record->desired_state === 'running' ? Heroicon::OutlinedStop : Heroicon::OutlinedPlay)
                    ->iconButton()
                    ->color(fn (DockerStack $record): string => $record->desired_state === 'running' ? 'warning' : 'success')
                    ->tooltip(fn (DockerStack $record): string => $record->desired_state === 'running' ? 'Stack stoppen' : 'Stack starten')
                    ->action(function (DockerStack $record): void {
                        $next = $record->desired_state === 'running' ? 'stopped' : 'running';
                        $record->update(['desired_state' => $next]);
                        Notification::make()
                            ->title($next === 'running' ? "Stack „{$record->stack_name}“ wird gestartet" : "Stack „{$record->stack_name}“ wird gestoppt")
                            ->success()
                            ->send();
                    }),
                Action::make('pull_redeploy')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Images aktualisieren (Pull & Redeploy)')
                    ->action(function (DockerStack $record): void {
                        if (DbSchema::hasTable('rivo_docker_deployments')) {
                            DB::table('rivo_docker_deployments')->insert([
                                'stack_id' => (int) $record->id,
                                'server_id' => (int) ($record->server_id ?: 1),
                                'trigger_type' => 'pull_update',
                                'triggered_by' => (string) (auth()->user()?->username ?? 'admin'),
                                'status' => 'queued',
                                'compose_snapshot' => (string) $record->compose_yaml,
                                'created_at' => now(),
                            ]);
                        }
                        if (DbSchema::hasTable('sys_datalog')) {
                            app(DatalogService::class)->record(
                                table: 'rivo_docker_stacks',
                                action: 'u',
                                primaryField: 'id',
                                primaryId: (int) $record->id,
                                oldRecord: [],
                                newRecord: array_merge($record->toArray(), ['action_trigger' => 'pull_update']),
                                serverId: (int) ($record->server_id ?: 1),
                            );
                        }
                        Notification::make()
                            ->title("Pull & Redeploy für „{$record->stack_name}“ eingereiht")
                            ->success()
                            ->send();
                    }),
                EditAction::make()->iconButton()->tooltip('Bearbeiten'),
                DeleteAction::make()->iconButton()->tooltip('Löschen'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDockerStacks::route('/'),
            'create' => CreateDockerStack::route('/create'),
            'edit' => EditDockerStack::route('/{record}/edit'),
        ];
    }
}
