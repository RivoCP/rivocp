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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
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
        return RivoLang::group('databases');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank-Instanz', 'Database Instance');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Datenbank-Instanzen', 'Database Instances');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('PostgreSQL, Redis & MongoDB', 'PostgreSQL, Redis & MongoDB');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Database Engine & Node')
                ->description('Run MariaDB/MySQL, PostgreSQL, Valkey, Redis, Dragonfly, KeyDB, and MongoDB side-by-side on the same website or on dedicated db_server nodes.')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Database Server Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('database'))
                        ->default(1)
                        ->required(),
                    Select::make('parent_domain_id')
                        ->label('Associated Website (optional)')
                        ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->default(0),
                    Select::make('engine')
                        ->label('Database Engine')
                        ->options(DatabaseEngineProvisioner::SUPPORTED_ENGINES)
                        ->default('mariadb')
                        ->live()
                        ->afterStateUpdated(fn ($state, callable $set) => $set('port', DatabaseEngineProvisioner::defaultPort((string) $state)))
                        ->required(),
                    TextInput::make('port')
                        ->label('Port')
                        ->numeric()
                        ->default(3306)
                        ->required(),
                    TextInput::make('name')
                        ->label('Database Name / Valkey Keyspace Prefix')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('username')
                        ->label('Username / ACL User')
                        ->required()
                        ->maxLength(128),
                    TextInput::make('plain_password')
                        ->label('Password (hashed at rest)')
                        ->password()
                        ->revealable()
                        ->helperText('Leave blank on edit to keep existing password.'),
                    Select::make('certificate_id')
                        ->label('TLS Certificate (Certificates Module)')
                        ->options(fn () => Certificate::query()->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable(),
                ]),
            Section::make('Engine-Specific & Security Options')
                ->columns(3)
                ->schema([
                    TextInput::make('memory_limit_mb')
                        ->label('Valkey / Redis Memory Limit (MB)')
                        ->numeric()
                        ->default(256),
                    Select::make('eviction_policy')
                        ->label('Valkey / Redis Eviction Policy')
                        ->options([
                            'allkeys-lru' => 'allkeys-lru (Recommended Cache)',
                            'volatile-lru' => 'volatile-lru',
                            'noeviction' => 'noeviction (Strict Queue/Session)',
                        ])
                        ->default('allkeys-lru'),
                    Select::make('mongo_role')
                        ->label('MongoDB User Role')
                        ->options([
                            'readWrite' => 'readWrite',
                            'read' => 'read (Read-Only)',
                            'dbAdmin' => 'dbAdmin',
                        ])
                        ->default('readWrite'),
                    TextInput::make('pg_extensions')
                        ->label('PostgreSQL Extensions (comma-separated)')
                        ->placeholder('uuid-ossp,pg_trgm,pgvector,postgis')
                        ->columnSpan(2),
                    TextInput::make('remote_ips')
                        ->label('Allowed Remote IPs (comma-separated)')
                        ->placeholder('10.0.0.10,10.0.0.11'),
                    Toggle::make('require_tls')
                        ->label('Require TLS')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('remote_access')
                        ->label('Allow Remote Access')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('backup_enabled')
                        ->label('Automated Backups')
                        ->formatStateUsing(fn ($s) => $s === 'y')
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('active')
                        ->label('Active')
                        ->formatStateUsing(fn ($s) => $s === 'y')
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
                    'valkey', 'redis' => 'danger',
                    'mongodb' => 'success',
                    'postgresql' => 'info',
                    default => 'primary',
                }),
                TextColumn::make('name')->label('DB / Prefix')->searchable()->sortable(),
                TextColumn::make('username')->label('User')->searchable(),
                TextColumn::make('port')->label('Port'),
                IconColumn::make('require_tls')->label('TLS')->boolean()->getStateUsing(fn ($r) => $r->require_tls === 'y'),
                IconColumn::make('remote_access')->label('Remote')->boolean()->getStateUsing(fn ($r) => $r->remote_access === 'y'),
                IconColumn::make('active')->label('Active')->boolean()->getStateUsing(fn ($r) => $r->active === 'y'),
            ])
            ->recordActions([
                Action::make('connection_info')
                    ->label('Connection & Commands')
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->color('info')
                    ->modalHeading('Connection URI & Provisioning Commands')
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
                                ->rows(5)
                                ->disabled(),
                            TextInput::make('backup')
                                ->label('Backup Command')
                                ->default((string) ($info['backup_command'] ?? ''))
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
