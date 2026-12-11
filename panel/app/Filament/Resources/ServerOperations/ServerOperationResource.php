<?php

namespace App\Filament\Resources\ServerOperations;

use App\Filament\Resources\ServerOperations\Pages\CreateServerOperation;
use App\Filament\Resources\ServerOperations\Pages\EditServerOperation;
use App\Filament\Resources\ServerOperations\Pages\ListServerOperations;
use App\Models\Server;
use App\Models\ServerOperation;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Facades\DB;

class ServerOperationResource extends Resource
{
    protected static ?string $model = ServerOperation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Server-Konfiguration', 'Server Operation');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Server-Operationen', 'Server Operations');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Server-Operationen & Härtung', 'Server Operations & Hardening');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Web, PHP-FPM & Cluster Zero-Downtime (#3654, #4504, #6677, #6839, #7101)')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Server Node')
                        ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                        ->required(),
                    TextInput::make('cluster_cron_jitter_sec')
                        ->label('Cluster Cron Jitter (0–10s for HA Mirrors)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(30)
                        ->default(0),
                    Toggle::make('graceful_reload_web')
                        ->label('Graceful Webserver Reload (Zero-Downtime)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('fpm_test_before_reload')
                        ->label('Validate PHP-FPM Config (--test) Before Reload')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('unified_fpm_socket_dir')
                        ->label('Unified PHP-FPM Socket Dir (/var/lib/php-fpm)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('harden_www_perms_0751')
                        ->label('Harden /var/www & /var/www/clients to 0751')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                ]),
            Section::make(\App\Support\RivoLang::label('BIND9-Sicherheit, DNSSEC-Richtlinie & Profiling', 'BIND9 Security, DNSSEC Policy & Profiling'))
                ->columns(2)
                ->schema([
                    TextInput::make('bind_rate_limit_rps')
                        ->label(\App\Support\RivoLang::label('BIND9 Rate-Limit (Antworten pro Sekunde)', 'BIND9 Rate Limit (responses-per-second)'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(1000)
                        ->default(15),
                    Toggle::make('bind_recursion_local_only')
                        ->label('BIND9 Restrict Recursion to Localhost Only')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('bind_dnssec_auto_policy')
                        ->label('BIND9 dnssec-policy default (Auto CDS/CDNSKEY)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('cron_profiling_enabled')
                        ->label('Enable server.sh Cronjob Profiling')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('hide_docroot_for_clients')
                        ->label('Hide Document Root Field for Clients (#7004)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    CheckboxList::make('disabled_monitor_crons')
                        ->label('Disabled Monitor Crons (#5308)')
                        ->options([
                            '100-monitor_database_size' => 'Database Size Monitor (heavy on huge DBs)',
                            '100-monitor_hd_quota' => 'Harddisk Quota Monitor',
                            '100-monitor_email_quota' => 'Email Quota Monitor',
                            '100-monitor_rkhunter' => 'RKHunter Log Monitor',
                            '100-monitor_clamav_log' => 'ClamAV Log Monitor',
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('server.server_name')->label('Server')->sortable()->searchable(),
                IconColumn::make('graceful_reload_web')->label('Graceful Reload')->boolean()->getStateUsing(fn ($record) => $record?->graceful_reload_web === 'y'),
                IconColumn::make('fpm_test_before_reload')->label('FPM --test')->boolean()->getStateUsing(fn ($record) => $record?->fpm_test_before_reload === 'y'),
                TextColumn::make('cluster_cron_jitter_sec')->label('Jitter (s)'),
                TextColumn::make('bind_rate_limit_rps')->label('DNS RRL (rps)'),
                IconColumn::make('bind_dnssec_auto_policy')->label('DNSSEC Policy')->boolean()->getStateUsing(fn ($record) => $record?->bind_dnssec_auto_policy === 'y'),
                IconColumn::make('cron_profiling_enabled')->label('Profiling')->boolean()->getStateUsing(fn ($record) => $record?->cron_profiling_enabled === 'y'),
            ])
            ->recordActions([
                Action::make('restart_services')
                    ->label('Restart Services')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Queues a remote action to reload/restart all managed services on this server node (#6905).')
                    ->action(function (ServerOperation $record): void {
                        DB::table('sys_remoteaction')->insert([
                            'server_id' => $record->server_id,
                            'tstamp' => time(),
                            'action_type' => 'rivo_restart_services',
                            'action_param' => 'all',
                            'action_state' => 'pending',
                            'response' => '',
                        ]);
                        Notification::make()->title("Service restart queued for Server #{$record->server_id}")->success()->send();
                    }),
                Action::make('reboot_server')
                    ->label('Reboot Server')
                    ->icon(Heroicon::OutlinedPower)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Queues a controlled system reboot via sys_remoteaction on this server node (#6774).')
                    ->action(function (ServerOperation $record): void {
                        DB::table('sys_remoteaction')->insert([
                            'server_id' => $record->server_id,
                            'tstamp' => time(),
                            'action_type' => 'rivo_reboot_server',
                            'action_param' => 'now',
                            'action_state' => 'pending',
                            'response' => '',
                        ]);
                        Notification::make()->title("Reboot queued for Server #{$record->server_id}")->warning()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServerOperations::route('/'),
            'create' => CreateServerOperation::route('/create'),
            'edit' => EditServerOperation::route('/{record}/edit'),
        ];
    }
}
