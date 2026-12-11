<?php

namespace RivoCP\FileManager\Filament\Resources;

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
use RivoCP\FileManager\Filament\Resources\Pages\CreateFileManagerInstance;
use RivoCP\FileManager\Filament\Resources\Pages\EditFileManagerInstance;
use RivoCP\FileManager\Filament\Resources\Pages\ListFileManagerInstances;
use RivoCP\FileManager\Models\FileManagerInstance;
use RivoCP\FileManager\Services\FileGatorV8ConfigGenerator;

class FileManagerInstanceResource extends Resource
{
    protected static ?string $model = FileManagerInstance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Support\RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Dateimanager-Instanz', 'File Manager Instance');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Dateimanager-Instanzen', 'File Manager Instances');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Dateimanager', 'File Manager');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('FileGator v8 Node & Chroot Configuration')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Cluster Server Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('filemanager'))
                        ->default(1)
                        ->required(),
                    TextInput::make('name')
                        ->label('Instance Name')
                        ->placeholder('Primary FileGator v8')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('public_url')
                        ->label('Public URL')
                        ->placeholder('https://files.example.com')
                        ->url()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('install_path')
                        ->label(\App\Support\RivoLang::label('Installationsverzeichnis', 'Install Directory'))
                        ->default('/var/www/rivocp-filemanager')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('filegator_version')
                        ->label('FileGator Version')
                        ->default('8.0.0')
                        ->required(),
                    TextInput::make('base_chroot_path')
                        ->label('Base Chroot Boundary')
                        ->default('/var/www/clients')
                        ->helperText('Websites must reside inside this directory (prevents path traversal).')
                        ->required(),
                ]),

            Section::make('SSO (HMAC-SHA256) & Upload Hardening')
                ->columns(2)
                ->schema([
                    TextInput::make('sso_endpoint_path')
                        ->label('SSO Entry Path')
                        ->default('/?r=/rivocp-sso')
                        ->required(),
                    TextInput::make('sso_token_ttl')
                        ->label('SSO Token TTL (seconds)')
                        ->numeric()
                        ->default(60)
                        ->minValue(15)
                        ->maxValue(300),
                    TextInput::make('max_upload_mb')
                        ->label(\App\Support\RivoLang::label('Max. Upload-Größe (MB)', 'Max Upload Size (MB)'))
                        ->numeric()
                        ->default(256)
                        ->minValue(8)
                        ->maxValue(4096),
                    TextInput::make('blocked_extensions')
                        ->label('Blocked File Extensions (comma-separated)')
                        ->default('exe,bat,cmd,com,msi,scr'),
                    Toggle::make('sso_enabled')
                        ->label('Enable 1-Click SSO from Websites')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('force_ssl')
                        ->label('Force HTTPS / SSL')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('allow_upload')
                        ->label('Allow File Uploads & Editing')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('allow_download')
                        ->label('Allow Downloads & Batch Downloads')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('allow_archive')
                        ->label('Allow ZIP Archive / Extract')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('allow_chmod')
                        ->label('Allow chmod (Not Recommended for Shared Hosting)')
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
                TextColumn::make('filegator_version')->label('Version')->badge()->color('info'),
                TextColumn::make('public_url')->label('URL')->url(fn ($record) => $record?->public_url, true),
                IconColumn::make('sso_enabled')->label('SSO')->boolean()->getStateUsing(fn ($record): bool => $record?->sso_enabled === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record): bool => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('preview_config')
                    ->label('Config & Install')
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->color('info')
                    ->modalHeading(fn (FileManagerInstance $record) => "FileGator v8 Hardened Config — {$record->name}")
                    ->modalSubmitAction(false)
                    ->form(function (FileManagerInstance $record) {
                        $files = app(FileGatorV8ConfigGenerator::class)->generateAll($record);

                        return [
                            Textarea::make('configuration_php')->label('configuration.php (FileGator v8)')->default($files['configuration_php'])->rows(10)->disabled(),
                            Textarea::make('rivocp_sso_adapter_php')->label('backend/Services/Auth/Adapters/RivoCpSsoAdapter.php')->default($files['rivocp_sso_adapter_php'])->rows(10)->disabled(),
                            Textarea::make('nginx_snippet')->label('NGINX Server Block')->default($files['nginx_snippet'])->rows(8)->disabled(),
                            Textarea::make('apache_snippet')->label('Apache2 VirtualHost')->default($files['apache_snippet'])->rows(8)->disabled(),
                            Textarea::make('install_script')->label('FileGator v8 Install Script')->default($files['install_script'])->rows(6)->disabled(),
                        ];
                    }),
                Action::make('rotate_secret')
                    ->label('Rotate SSO Secret')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (FileManagerInstance $record): void {
                        $record->rotateSecret();
                        Notification::make()
                            ->title('FileGator v8 SSO HMAC secret rotated')
                            ->body('Re-deploy configuration.php from "Config & Install".')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFileManagerInstances::route('/'),
            'create' => CreateFileManagerInstance::route('/create'),
            'edit' => EditFileManagerInstance::route('/{record}/edit'),
        ];
    }
}
