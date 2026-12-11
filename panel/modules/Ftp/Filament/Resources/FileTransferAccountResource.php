<?php

namespace RivoCP\Ftp\Filament\Resources;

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
use RivoCP\Ftp\Filament\Resources\Pages\CreateFileTransferAccount;
use RivoCP\Ftp\Filament\Resources\Pages\EditFileTransferAccount;
use RivoCP\Ftp\Filament\Resources\Pages\ListFileTransferAccounts;
use RivoCP\Ftp\Models\FileTransferAccount;
use RivoCP\Ftp\Services\FileTransferConfigGenerator;

class FileTransferAccountResource extends Resource
{
    protected static ?string $model = FileTransferAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderArrowDown;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('FTPS/SFTP-Konto', 'FTPS / SFTP Account');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('FTPS/SFTP-Konten', 'FTPS / SFTP Accounts');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('FTPS / SFTP', 'FTPS / SFTP');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Dateiübertragungs-Konto (FTPS & SFTP)', 'File Transfer Account (Pure-FTPd FTPS & OpenSSH SFTP-only)'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('File / Web Server Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('ftp'))
                        ->default(1)
                        ->required(),
                    Select::make('parent_domain_id')
                        ->label('Website (optional)')
                        ->options(fn () => WebDomain::query()->where('type', 'vhost')->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->default(0),
                    Select::make('protocol')
                        ->label(\App\Support\RivoLang::label('Protokoll', 'Protocol'))
                        ->options([
                            'sftp' => 'SFTP-only (OpenSSH internal-sftp Chroot · Recommended)',
                            'ftps' => 'FTPS (Pure-FTPd · TLS 1.2/1.3)',
                            'both' => 'Both SFTP-only + FTPS',
                        ])
                        ->default('sftp')
                        ->required(),
                    TextInput::make('username')
                        ->label(\App\Support\RivoLang::label('Benutzername', 'Username'))
                        ->required()
                        ->maxLength(64),
                    TextInput::make('plain_password')
                        ->label(\App\Support\RivoLang::label('Passwort (verschlüsselt gespeichert)', 'Password (hashed at rest)'))
                        ->password()
                        ->revealable()
                        ->helperText('Optional for SSH-Key-only SFTP accounts. Leave blank on edit to keep current password.'),
                    TextInput::make('chroot_dir')
                        ->label(\App\Support\RivoLang::label('Chroot-Verzeichnis', 'Chroot Directory'))
                        ->placeholder('/var/www/clients/client1/web1')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('ssh_public_key')
                        ->label('SSH Public Key(s) (for SFTP-only Key Auth)')
                        ->placeholder('ssh-ed25519 AAAA... user@workstation')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
            Section::make(\App\Support\RivoLang::label('TLS, Sicherheit & Bandbreiten-Limits', 'TLS, Security & Bandwidth Limits'))
                ->columns(3)
                ->schema([
                    Select::make('certificate_id')
                        ->label('FTPS TLS Certificate (Certificates Module)')
                        ->options(fn () => Certificate::query()->where('bind_ftp', 'y')->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable(),
                    TextInput::make('quota_mb')
                        ->label(\App\Support\RivoLang::label('Speicherlimit (MB, -1 = unbegrenzt)', 'Quota (MB, -1 = unlimited)'))
                        ->numeric()
                        ->default(-1),
                    TextInput::make('ul_bandwidth_kb')
                        ->label(\App\Support\RivoLang::label('Upload-Limit (KB/s, -1 = unbegrenzt)', 'Upload Limit (KB/s, -1 = unlimited)'))
                        ->numeric()
                        ->default(-1),
                    TextInput::make('dl_bandwidth_kb')
                        ->label(\App\Support\RivoLang::label('Download-Limit (KB/s, -1 = unbegrenzt)', 'Download Limit (KB/s, -1 = unlimited)'))
                        ->numeric()
                        ->default(-1),
                    TextInput::make('allowed_ips')
                        ->label('Allowed Client IPs (comma-separated)')
                        ->placeholder('203.0.113.10')
                        ->columnSpan(2),
                    Toggle::make('require_tls')
                        ->label('Force TLS (No Plaintext FTP)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('password_auth_enabled')
                        ->label(\App\Support\RivoLang::label('Passwort-Anmeldung erlauben (SFTP)', 'Allow Password Auth (SFTP)'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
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
                TextColumn::make('username')->label(\App\Support\RivoLang::label('Benutzername', 'Username'))->searchable()->sortable(),
                TextColumn::make('protocol')->label(\App\Support\RivoLang::label('Protokoll', 'Protocol'))->badge()->color(fn (?string $p) => match ($p) {
                    'sftp' => 'success',
                    'both' => 'info',
                    default => 'warning',
                }),
                TextColumn::make('chroot_dir')->label('Chroot Dir')->limit(32),
                IconColumn::make('require_tls')->label('TLS')->boolean()->getStateUsing(fn ($record) => $record?->require_tls === 'y'),
                IconColumn::make('password_auth_enabled')->label('PW Auth')->boolean()->getStateUsing(fn ($record) => $record?->password_auth_enabled === 'y'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('preview_config')
                    ->label('Config & URI')
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->color('info')
                    ->modalHeading('FTPS / SFTP Connection & Server Config')
                    ->modalSubmitAction(false)
                    ->form(function (FileTransferAccount $record): array {
                        $info = app(FileTransferConfigGenerator::class)->describe($record);
                        $fields = [
                            TextInput::make('uris')
                                ->label('Connection URI(s)')
                                ->default(implode('  |  ', $info['uris']))
                                ->disabled(),
                        ];
                        if (! empty($info['openssh_sftp_block'])) {
                            $fields[] = Textarea::make('openssh')
                                ->label('OpenSSH internal-sftp Chroot Block')
                                ->default($info['openssh_sftp_block'])
                                ->rows(8)
                                ->disabled();
                        }
                        if (! empty($info['pureftpd_config'])) {
                            $fields[] = Textarea::make('pureftpd')
                                ->label('Pure-FTPd FTPS Config')
                                ->default($info['pureftpd_config'])
                                ->rows(8)
                                ->disabled();
                        }

                        return $fields;
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFileTransferAccounts::route('/'),
            'create' => CreateFileTransferAccount::route('/create'),
            'edit' => EditFileTransferAccount::route('/{record}/edit'),
        ];
    }
}
