<?php

namespace RivoCP\Certificates\Filament\Resources;

use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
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
use RivoCP\Certificates\Filament\Resources\Pages\CreateCertificate;
use RivoCP\Certificates\Filament\Resources\Pages\EditCertificate;
use RivoCP\Certificates\Filament\Resources\Pages\ListCertificates;
use RivoCP\Certificates\Models\Certificate;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 0;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('security');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('TLS-Zertifikat', 'TLS Certificate');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('TLS-Zertifikate', 'TLS Certificates');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('TLS-Zertifikate', 'TLS Certificates');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Zertifikat & ACME-Einstellungen', 'Certificate & ACME Settings'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label(\App\Support\RivoLang::label('Ziel-Server-Node', 'Target Server Node'))
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('certificates'))
                        ->default(1)
                        ->required(),
                    TextInput::make('domain')
                        ->label(\App\Support\RivoLang::label('Primäre Domain / Hostname', 'Primary Domain / Hostname'))
                        ->placeholder('mail.example.com')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('san_domains')
                        ->label(\App\Support\RivoLang::label('SAN-Domains (komma- oder zeilengetrennt)', 'SAN Domains (comma or newline separated)'))
                        ->placeholder("www.example.com\nftp.example.com\nmail.example.com")
                        ->rows(2)
                        ->columnSpanFull(),
                    Select::make('acme_provider')
                        ->label(\App\Support\RivoLang::label('ACME-CA-Anbieter', 'ACME CA Provider'))
                        ->options([
                            'letsencrypt' => "Let's Encrypt (acme.sh)",
                            'zerossl' => 'ZeroSSL',
                            'buypass' => 'Buypass',
                            'google' => 'Google Trust Services',
                            'custom' => 'Custom ACME Directory',
                        ])
                        ->default('letsencrypt')
                        ->required(),
                    Select::make('key_type')
                        ->label(\App\Support\RivoLang::label('Schlüssel-Algorithmus', 'Key Algorithm'))
                        ->options([
                            'ec-384' => 'ECDSA P-384 (Recommended)',
                            'rsa-4096' => 'RSA 4096-bit',
                        ])
                        ->default('ec-384')
                        ->selectablePlaceholder(false)
                        ->required(),
                    Select::make('challenge_type')
                        ->label(\App\Support\RivoLang::label('ACME-Validierung', 'ACME Challenge'))
                        ->options([
                            'http-01' => 'HTTP-01 (Webroot)',
                            'dns-01' => 'DNS-01 (Wildcard & Multi-Server)',
                        ])
                        ->default('http-01')
                        ->required(),
                    TextInput::make('dns_provider')
                        ->label('acme.sh DNS Provider (for DNS-01)')
                        ->placeholder('dns_cf, dns_pdns, dns_nsupdate')
                        ->maxLength(64),
                ]),
            Section::make(\App\Support\RivoLang::label('Geteilte Multi-Service-Bindungen', 'Shared Multi-Service Bindings'))
                ->description(\App\Support\RivoLang::label('Verwendet dieses Zertifikat gemeinsam für Web, Mail (SMTP/IMAP/DANE) und FTP (Pure-FTPd TLS).', 'Use this single certificate across Web, Mail (SMTP/IMAP/DANE) and FTP (Pure-FTPd TLS).'))
                ->columns(4)
                ->schema([
                    Toggle::make('bind_web')
                        ->label('Web (Apache / NGINX)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('bind_mail')
                        ->label('Mail (SMTP / IMAP / DANE)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('bind_ftp')
                        ->label('FTP (Pure-FTPd TLS)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('auto_renew')
                        ->label('Auto-Renew (acme.sh)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($state) => $state ? 'y' : 'n')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')->label('Domain')->searchable()->sortable(),
                TextColumn::make('acme_provider')->label('CA')->badge()->color('info'),
                TextColumn::make('key_type')->label(\App\Support\RivoLang::label('Schlüssel', 'Key'))->badge(),
                IconColumn::make('bind_web')->label('Web')->boolean()->getStateUsing(fn ($record) => $record?->bind_web === 'y'),
                IconColumn::make('bind_mail')->label('Mail')->boolean()->getStateUsing(fn ($record) => $record?->bind_mail === 'y'),
                IconColumn::make('bind_ftp')->label('FTP')->boolean()->getStateUsing(fn ($record) => $record?->bind_ftp === 'y'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state) => match ($state) {
                    'active' => 'success',
                    'pending' => 'warning',
                    'error' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('expires_at')->label(\App\Support\RivoLang::label('Läuft ab', 'Expires'))->dateTime('Y-m-d'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
            'create' => CreateCertificate::route('/create'),
            'edit' => EditCertificate::route('/{record}/edit'),
        ];
    }
}
