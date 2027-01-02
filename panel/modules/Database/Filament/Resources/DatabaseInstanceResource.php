<?php

namespace RivoCP\Database\Filament\Resources;

use App\Models\WebDomain;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Database\Filament\Resources\Pages\CreateDatabaseInstance;
use RivoCP\Database\Filament\Resources\Pages\EditDatabaseInstance;
use RivoCP\Database\Filament\Resources\Pages\ListDatabaseInstances;
use RivoCP\Database\Models\DatabaseInstance;
use RivoCP\Database\Services\DatabaseEngineProvisioner;

class DatabaseInstanceResource extends Resource
{
    protected static ?string $model = DatabaseInstance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank', 'Database');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbanken', 'Databases');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbanken', 'Databases');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(RivoLang::label('Datenbank-Engine & Server', 'Database Engine & Node'))
                ->description(RivoLang::label(
                    'Es werden nur auf dem Server installierte Engines angezeigt. Weitere Engines & MariaDB-Versionen verwaltest du unter System → App Store & Software.',
                    'Only engines currently installed on this server are listed. Manage additional engines & MariaDB versions under System → App Store & Software.'
                ))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label(\App\Support\RivoLang::label('Datenbank-Server-Node', 'Database Server Node'))
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('database'))
                        ->default(1)
                        ->required(),
                    Select::make('parent_domain_id')
                        ->label(RivoLang::label('Zugeordnete Website (optional)', 'Associated Website (optional)'))
                        ->placeholder(RivoLang::label('Keine Website zugeordnet', 'No website linked'))
                        ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->nullable()
                        ->formatStateUsing(fn ($state) => (int) $state > 0 ? (int) $state : null)
                        ->dehydrateStateUsing(fn ($state) => (int) ($state ?: 0)),
                    Select::make('engine')
                        ->label(RivoLang::label('Installierte Datenbank-Engine', 'Installed Database Engine'))
                        ->options(fn (?DatabaseInstance $record): array => DatabaseEngineProvisioner::installedEngineOptions($record?->engine))
                        ->default(fn (): string => array_key_first(DatabaseEngineProvisioner::installedEngineOptions()) ?: 'mariadb')
                        ->live()
                        ->afterStateUpdated(fn ($state, callable $set) => $set('port', DatabaseEngineProvisioner::defaultPort((string) $state)))
                        ->required(),
                    TextInput::make('port')
                        ->label('Port')
                        ->numeric()
                        ->default(3306)
                        ->required(),
                    TextInput::make('name')
                        ->label(fn (Get $get): string => in_array((string) ($get('engine') ?? 'mariadb'), ['valkey', 'redis', 'dragonfly', 'keydb'], true)
                            ? RivoLang::label('Keyspace-Prefix / Namespace', 'Keyspace Prefix / Namespace')
                            : RivoLang::label('Datenbankname', 'Database Name'))
                        ->required()
                        ->maxLength(128),
                    TextInput::make('username')
                        ->label(fn (Get $get): string => in_array((string) ($get('engine') ?? 'mariadb'), ['valkey', 'redis', 'dragonfly', 'keydb'], true)
                            ? RivoLang::label('ACL-Benutzername', 'ACL Username')
                            : RivoLang::label('Benutzername', 'Username'))
                        ->autocomplete('off')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('plain_password')
                        ->label(RivoLang::label('Passwort (verschlüsselt gespeichert)', 'Password (hashed at rest)'))
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->helperText(fn (string $operation): ?string => $operation === 'edit'
                            ? RivoLang::label('Beim Bearbeiten leer lassen, um das bestehende Passwort zu behalten.', 'Leave blank on edit to keep existing password.')
                            : null),
                    Select::make('certificate_id')
                        ->label(RivoLang::label('TLS-Zertifikat (Zertifikate-Modul)', 'TLS Certificate (Certificates Module)'))
                        ->options(fn () => Certificate::query()->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable()
                        ->visible(fn (Get $get): bool => (bool) $get('require_tls')),
                ]),
            Section::make(RivoLang::label('In-Memory / Cache Optionen (Valkey · Redis · Dragonfly · KeyDB)', 'In-Memory / Cache Options (Valkey · Redis · Dragonfly · KeyDB)'))
                ->columns(2)
                ->visible(fn (Get $get): bool => in_array((string) ($get('engine') ?? ''), ['valkey', 'redis', 'dragonfly', 'keydb'], true))
                ->schema([
                    TextInput::make('memory_limit_mb')
                        ->label(RivoLang::label('RAM-Limit (MB)', 'Memory Limit (MB)'))
                        ->numeric()
                        ->default(256),
                    Select::make('eviction_policy')
                        ->label(RivoLang::label('Eviction Policy', 'Eviction Policy'))
                        ->options([
                            'allkeys-lru' => 'allkeys-lru (Recommended Cache)',
                            'volatile-lru' => 'volatile-lru',
                            'noeviction' => 'noeviction (Strict Queue/Session)',
                        ])
                        ->default('allkeys-lru'),
                ]),
            Section::make(RivoLang::label('PostgreSQL Optionen', 'PostgreSQL Options'))
                ->visible(fn (Get $get): bool => (string) ($get('engine') ?? '') === 'postgresql')
                ->schema([
                    TextInput::make('pg_extensions')
                        ->label(RivoLang::label('PostgreSQL Extensions (kommagetrennt)', 'PostgreSQL Extensions (comma-separated)'))
                        ->placeholder('uuid-ossp,pg_trgm,pgvector,postgis'),
                ]),
            Section::make(RivoLang::label('MongoDB Optionen', 'MongoDB Options'))
                ->visible(fn (Get $get): bool => (string) ($get('engine') ?? '') === 'mongodb')
                ->schema([
                    Select::make('mongo_role')
                        ->label(RivoLang::label('MongoDB Benutzerrolle', 'MongoDB User Role'))
                        ->options([
                            'readWrite' => 'readWrite',
                            'read' => 'read (Read-Only)',
                            'dbAdmin' => 'dbAdmin',
                        ])
                        ->default('readWrite'),
                ]),
            Section::make(RivoLang::label('Sicherheit, Netzwerk & Backups', 'Security, Network & Backups'))
                ->columns(2)
                ->schema([
                    Toggle::make('require_tls')
                        ->label(RivoLang::label('TLS erzwingen', 'Require TLS'))
                        ->live()
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('remote_access')
                        ->label(RivoLang::label('Externen Zugriff erlauben', 'Allow Remote Access'))
                        ->live()
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    TextInput::make('remote_ips')
                        ->label(RivoLang::label('Erlaubte Remote-IPs (kommagetrennt)', 'Allowed Remote IPs (comma-separated)'))
                        ->placeholder('10.0.0.10,10.0.0.11')
                        ->visible(fn (Get $get): bool => (bool) $get('remote_access'))
                        ->columnSpanFull(),
                    Toggle::make('backup_enabled')
                        ->label(RivoLang::label('Automatische Backups', 'Automated Backups'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('active')
                        ->label(RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('engine')->label('Engine')->badge()->color(fn (?string $e) => match ($e) {
                    'valkey', 'redis', 'dragonfly', 'keydb' => 'danger',
                    'mongodb' => 'success',
                    'postgresql' => 'info',
                    default => 'primary',
                }),
                TextColumn::make('name')->label(\App\Support\RivoLang::label('DB / Präfix', 'DB / Prefix'))->searchable()->sortable(),
                TextColumn::make('username')->label(\App\Support\RivoLang::label('Benutzer', 'User'))->searchable(),
                TextColumn::make('port')->label('Port'),
                IconColumn::make('require_tls')->label('TLS')->boolean()->getStateUsing(fn ($record) => $record?->require_tls === 'y'),
                IconColumn::make('remote_access')->label('Remote')->boolean()->getStateUsing(fn ($record) => $record?->remote_access === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->filters([
                SelectFilter::make('engine')
                    ->label('Engine')
                    ->options(fn (): array => DatabaseEngineProvisioner::installedEngineOptions()),
            ])
            ->recordActions([
                Action::make('connection_info')
                    ->label(\App\Support\RivoLang::label('Verbindung & Befehle', 'Connection & Commands'))
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->color('info')
                    ->modalHeading('Connection URI, APT Install & Provisioning Commands')
                    ->modalSubmitAction(false)
                    ->form(function (DatabaseInstance $record): array {
                        $info = app(DatabaseEngineProvisioner::class)->describe($record);

                        return [
                            TextInput::make('uri')
                                ->label('Connection URI')
                                ->default($info['connection_uri'])
                                ->disabled(),
                            Textarea::make('statements')
                                ->label('Provisioning Statements')
                                ->default(implode("\n", $info['provision_statements']))
                                ->rows(4)
                                ->disabled(),
                            TextInput::make('backup')
                                ->label(\App\Support\RivoLang::label('Backup-Befehl', 'Backup Command'))
                                ->default((string) ($info['backup_command'] ?? ''))
                                ->disabled(),
                            Textarea::make('apt_install')
                                ->label(\App\Support\RivoLang::label('Debian / Ubuntu APT-Installationsbefehl', 'Debian / Ubuntu APT Install Command'))
                                ->default(DatabaseEngineProvisioner::installCommand((string) $record->engine))
                                ->rows(2)
                                ->disabled(),
                        ];
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDatabaseInstances::route('/'),
            'create' => CreateDatabaseInstance::route('/create'),
            'edit' => EditDatabaseInstance::route('/{record}/edit'),
        ];
    }
}
