<?php

namespace RivoCP\PhpMyAdmin\Filament\Resources;

use App\Services\ModuleRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\PhpMyAdmin\Filament\Resources\Pages\CreatePhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Filament\Resources\Pages\EditPhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Filament\Resources\Pages\ListPhpMyAdminInstances;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Services\PhpMyAdminConfigGenerator;

class PhpMyAdminInstanceResource extends Resource
{
    protected static ?string $model = PhpMyAdminInstance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Support\RivoLang::group('databases');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin-Instanz', 'phpMyAdmin Instance');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin-Instanzen', 'phpMyAdmin Instances');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('phpMyAdmin-Instanzen', 'phpMyAdmin Instances');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('phpMyAdmin Server Node & Endpoint')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Cluster Server Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('phpmyadmin'))
                        ->default(1)
                        ->required(),
                    TextInput::make('name')
                        ->label('Instance Name')
                        ->placeholder('Primary phpMyAdmin')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('public_url')
                        ->label('Public URL')
                        ->placeholder('https://pma.example.com')
                        ->url()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('install_path')
                        ->label(\App\Support\RivoLang::label('Installationsverzeichnis', 'Install Directory'))
                        ->default('/usr/share/phpmyadmin')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('db_host')
                        ->label(\App\Support\RivoLang::label('Datenbank-Host', 'Database Host'))
                        ->default('127.0.0.1')
                        ->required(),
                    TextInput::make('db_port')
                        ->label(\App\Support\RivoLang::label('Datenbank-Port', 'Database Port'))
                        ->numeric()
                        ->default(3306)
                        ->required(),
                ]),

            Section::make('Single Sign-On (HMAC-SHA256) & Security Hardening')
                ->columns(2)
                ->schema([
                    Select::make('auth_type')
                        ->label('Authentication Mode')
                        ->options([
                            'signon' => 'RivoCP Single Sign-On (HMAC-SHA256 — Recommended)',
                            'cookie' => 'Standard Cookie Login',
                        ])
                        ->default('signon')
                        ->required(),
                    TextInput::make('sso_endpoint_path')
                        ->label('SSO Signon Bridge Path')
                        ->default('/rivocp-signon.php')
                        ->required(),
                    TextInput::make('sso_token_ttl')
                        ->label('SSO Token TTL (seconds)')
                        ->numeric()
                        ->default(60)
                        ->minValue(15)
                        ->maxValue(300),
                    TextInput::make('max_upload_mb')
                        ->label(\App\Support\RivoLang::label('Max. SQL-Import / Upload (MB)', 'Max SQL Import / Upload (MB)'))
                        ->numeric()
                        ->default(128)
                        ->minValue(8)
                        ->maxValue(2048),
                    TextInput::make('session_timeout_seconds')
                        ->label('Session Timeout (seconds)')
                        ->numeric()
                        ->default(1440)
                        ->minValue(300)
                        ->maxValue(86400),
                    Toggle::make('sso_enabled')
                        ->label(\App\Support\RivoLang::label('1-Klick-SSO aus Datenbanken aktivieren', 'Enable 1-Click SSO from Databases'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('force_ssl')
                        ->label('Force HTTPS / SSL')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('hide_system_databases')
                        ->label(\App\Support\RivoLang::label('System-Datenbanken ausblenden (mysql, sys, information_schema)', 'Hide System Databases (mysql, sys, information_schema)'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('allow_root_login')
                        ->label('Allow MySQL root Login (Not Recommended)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Textarea::make('ip_allowlist')
                        ->label('IP Allowlist (optional, one IP/CIDR per line)')
                        ->placeholder("10.0.0.0/8\n192.168.1.0/24")
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Instance')->searchable()->sortable(),
                TextColumn::make('public_url')->label('URL')->url(fn ($record) => $record?->public_url, true),
                TextColumn::make('auth_type')->label('Auth')->badge()->color('info'),
                IconColumn::make('sso_enabled')->label('SSO')->boolean()->getStateUsing(fn ($record): bool => $record?->sso_enabled === 'y'),
                IconColumn::make('force_ssl')->label('HTTPS')->boolean()->getStateUsing(fn ($record): bool => $record?->force_ssl === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('preview_config')
                    ->label('Config & Install')
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->color('info')
                    ->modalHeading(fn (PhpMyAdminInstance $record) => "phpMyAdmin Hardened Config — {$record->name}")
                    ->modalSubmitAction(false)
                    ->form(function (PhpMyAdminInstance $record) {
                        $files = app(PhpMyAdminConfigGenerator::class)->generateAll($record);

                        return [
                            Textarea::make('config_inc_php')->label('config.inc.php')->default($files['config_inc_php'])->rows(10)->disabled(),
                            Textarea::make('rivocp_signon_php')->label('rivocp-signon.php (HMAC-SHA256 SSO)')->default($files['rivocp_signon_php'])->rows(10)->disabled(),
                            Textarea::make('nginx_snippet')->label('NGINX Hardened Location')->default($files['nginx_snippet'])->rows(8)->disabled(),
                            Textarea::make('apache_snippet')->label('Apache2 Hardened Config')->default($files['apache_snippet'])->rows(8)->disabled(),
                            Textarea::make('install_script')->label('Server Install Script')->default($files['install_script'])->rows(5)->disabled(),
                        ];
                    }),
                Action::make('rotate_secrets')
                    ->label('Rotate Secrets')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (PhpMyAdminInstance $record): void {
                        $record->rotateSecrets();
                        Notification::make()
                            ->title('Blowfish & SSO HMAC secrets rotated')
                            ->body('Re-deploy config.inc.php and rivocp-signon.php from "Config & Install".')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhpMyAdminInstances::route('/'),
            'create' => CreatePhpMyAdminInstance::route('/create'),
            'edit' => EditPhpMyAdminInstance::route('/{record}/edit'),
        ];
    }
}
