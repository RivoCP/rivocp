<?php

namespace App\Filament\Resources\BackupTargets;

use App\Filament\Resources\BackupTargets\Pages\CreateBackupTarget;
use App\Filament\Resources\BackupTargets\Pages\EditBackupTarget;
use App\Filament\Resources\BackupTargets\Pages\ListBackupTargets;
use App\Models\BackupTarget;
use App\Models\Server;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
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

class BackupTargetResource extends Resource
{
    protected static ?string $model = BackupTarget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Backup-Ziel', 'Backup Target');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Backup-Ziele', 'Backup Targets');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Offsite-Backups', 'Offsite Backups');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Remote-Backup-Repository', 'Remote Repository'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label(\App\Support\RivoLang::label('Server-Node', 'Server Node'))
                        ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                        ->default(1)
                        ->required(),
                    TextInput::make('name')->label(\App\Support\RivoLang::label('Zielname', 'Target Name'))->placeholder('BorgBase EU Offsite')->required()->maxLength(128),
                    Select::make('driver')
                        ->label(\App\Support\RivoLang::label('Backup-Treiber', 'Backup Driver'))
                        ->options(fn ($record): array => \App\Support\WebServerDetector::backupDriverOptions(is_object($record) ? (string) ($record->driver ?? '') : null))
                        ->default(fn (): string => array_key_first(\App\Support\WebServerDetector::backupDriverOptions()) ?? 's3')
                        ->selectablePlaceholder(false)
                        ->required(),
                    TextInput::make('repository_url')
                        ->label(\App\Support\RivoLang::label('Repository- / Endpunkt-URL', 'Repository / Endpoint URL'))
                        ->placeholder('ssh://user@repo.borgbase.com/./repo')
                        ->required()
                        ->maxLength(512),
                    TextInput::make('passphrase_encrypted')
                        ->label(\App\Support\RivoLang::label('Verschlüsselungs-Passphrase / Secret (verschlüsselt)', 'Encryption Passphrase / Access Secret (Stored Encrypted)'))
                        ->password()
                        ->revealable(),
                    Textarea::make('ssh_key_encrypted')
                        ->label(\App\Support\RivoLang::label('Privater SSH-Schlüssel (verschlüsselt, optional)', 'SSH Private Key (Stored Encrypted, optional)'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
            Section::make(\App\Support\RivoLang::label('Datenbank-Konsistenz, Ausführung & Aufbewahrung (GFS)', 'Database Consistency, Async Execution & GFS Retention'))
                ->columns(3)
                ->schema([
                    Toggle::make('innodb_single_transaction')
                        ->label('InnoDB --single-transaction (#6261)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('async_execution')
                        ->label(\App\Support\RivoLang::label('Backups asynchron ausführen', 'Run Backups Asynchronously'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('mail_backup_enabled')
                        ->label(\App\Support\RivoLang::label('Postfächer in BorgBackup einschließen', 'Include Mailboxes in BorgBackup'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    TextInput::make('retention_daily')->label(\App\Support\RivoLang::label('Täglich behalten', 'Keep Daily'))->numeric()->default(7),
                    TextInput::make('retention_weekly')->label(\App\Support\RivoLang::label('Wöchentlich behalten', 'Keep Weekly'))->numeric()->default(4),
                    TextInput::make('retention_monthly')->label(\App\Support\RivoLang::label('Monatlich behalten', 'Keep Monthly'))->numeric()->default(3),
                    Toggle::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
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
                TextColumn::make('name')->label(\App\Support\RivoLang::label('Ziel', 'Target'))->searchable()->sortable(),
                TextColumn::make('server.server_name')->label('Server')->sortable(),
                TextColumn::make('driver')->label(\App\Support\RivoLang::label('Treiber', 'Driver'))->badge(),
                TextColumn::make('repository_url')->label('Repository')->limit(45),
                IconColumn::make('innodb_single_transaction')->label('InnoDB TX')->boolean()->getStateUsing(fn ($record) => $record?->innodb_single_transaction === 'y'),
                IconColumn::make('mail_backup_enabled')->label('Mail Borg')->boolean()->getStateUsing(fn ($record) => $record?->mail_backup_enabled === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('preview_command')
                    ->label(\App\Support\RivoLang::label('Befehlsvorschau', 'Command Preview'))
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->color('info')
                    ->modalHeading('Generated Offsite Backup & Prune Commands')
                    ->modalSubmitAction(false)
                    ->form(fn (BackupTarget $record): array => [
                        Textarea::make('cmd')
                            ->label(\App\Support\RivoLang::label('CLI-Befehle', 'CLI Commands'))
                            ->default(self::buildCommands($record))
                            ->rows(10)
                            ->disabled(),
                    ]),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function buildCommands(BackupTarget $record): string
    {
        $repo = escapeshellarg($record->repository_url);
        $dumpFlags = $record->innodb_single_transaction === 'y' ? '--quick --single-transaction' : '--quick';
        $lines = [
            "# Driver: {$record->driver} (Async: {$record->async_execution})",
            "mysqldump {$dumpFlags} --all-databases > /var/backup/dump.sql",
        ];
        if ($record->driver === 'restic') {
            $paths = '/var/www /var/backup/dump.sql'.($record->mail_backup_enabled === 'y' ? ' /var/vmail' : '');
            $lines[] = "restic -r {$repo} backup {$paths}";
            $lines[] = "restic -r {$repo} forget --keep-daily {$record->retention_daily} --keep-weekly {$record->retention_weekly} --keep-monthly {$record->retention_monthly} --prune";
        } elseif ($record->driver === 'rclone') {
            $lines[] = "rclone sync /var/backup {$repo} --transfers 4 --fast-list";
        } elseif ($record->driver === 'borg_remote') {
            $paths = '/var/www /var/backup/dump.sql' . ($record->mail_backup_enabled === 'y' ? ' /var/vmail' : '');
            $lines[] = "borg create --compression zstd,3 {$repo}::'rivocp-{now}' {$paths}";
            $lines[] = "borg prune --keep-daily={$record->retention_daily} --keep-weekly={$record->retention_weekly} --keep-monthly={$record->retention_monthly} {$repo}";
            $lines[] = "borg compact {$repo}";
        } elseif ($record->driver === 's3') {
            $lines[] = "rclone sync /var/backup {$repo} --transfers 4";
        } else {
            $lines[] = "rsync -az --delete /var/backup/ {$repo}";
        }

        return implode("\n", $lines);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBackupTargets::route('/'),
            'create' => CreateBackupTarget::route('/create'),
            'edit' => EditBackupTarget::route('/{record}/edit'),
        ];
    }
}
