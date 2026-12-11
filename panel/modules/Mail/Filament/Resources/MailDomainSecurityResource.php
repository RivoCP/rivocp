<?php

namespace RivoCP\Mail\Filament\Resources;

use App\Models\MailDomain;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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
use RivoCP\Mail\Filament\Resources\Pages\CreateMailDomainSecurity;
use RivoCP\Mail\Filament\Resources\Pages\EditMailDomainSecurity;
use RivoCP\Mail\Filament\Resources\Pages\ListMailDomainSecurities;
use RivoCP\Mail\Models\MailDomainSecurity;

class MailDomainSecurityResource extends Resource
{
    protected static ?string $model = MailDomainSecurity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 7;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('email');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Mail-Sicherheit', 'Mail Security');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Mail-Sicherheit (DKIM / ARC)', 'Mail Security (DKIM / ARC)');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Mail-Sicherheit (DKIM / ARC / MTA-STS)', 'Mail Security (DKIM / ARC / MTA-STS)');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Mail-Engine & DKIM-Signatur', 'Mail Engine & Signing'))
                ->columns(2)
                ->schema([
                    Select::make('mail_domain_id')
                        ->label(\App\Support\RivoLang::label('E-Mail-Domain', 'Mail Domain'))
                        ->options(fn () => MailDomain::query()->pluck('domain', 'domain_id'))
                        ->searchable()
                        ->required(),
                    Select::make('mail_engine')
                        ->label('Mail Engine Driver')
                        ->options([
                            'postfix_dovecot' => 'Postfix + Dovecot + Sieve + Rspamd',
                            'external_rest' => 'External REST Mail Node',
                        ])
                        ->default('postfix_dovecot')
                        ->required(),
                    Select::make('dkim_algo')
                        ->label('DKIM Algorithm')
                        ->options([
                            'dual' => 'Dual RSA-2048 + Ed25519 (Recommended)',
                            'rsa2048' => 'RSA-2048',
                            'ed25519' => 'Ed25519',
                        ])
                        ->default('dual')
                        ->required(),
                    Select::make('certificate_id')
                        ->label('Shared Mail-Server PTR Certificate (optional override)')
                        ->options(fn () => Certificate::query()->where('bind_mail', 'y')->pluck('domain', 'id'))
                        ->searchable()
                        ->nullable(),
                    Toggle::make('arc_enabled')
                        ->label('ARC Signing (RFC 8617)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('dane_enabled')
                        ->label('DANE TLSA (Central PTR)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                ]),
            Section::make('MTA-STS, TLS-RPT, BIMI & Modern Protocols')
                ->columns(3)
                ->schema([
                    Select::make('mta_sts_mode')
                        ->label('MTA-STS Mode (RFC 8461)')
                        ->options([
                            'none' => 'Disabled (none)',
                            'testing' => 'Testing (report only)',
                            'enforce' => 'Enforce (strict TLS)',
                        ])
                        ->default('testing')
                        ->required(),
                    TextInput::make('mta_sts_max_age')
                        ->label(\App\Support\RivoLang::label('MTA-STS Max-Age (Sek.)', 'MTA-STS Max Age (sec)'))
                        ->numeric()
                        ->default(604800),
                    TextInput::make('tls_rpt_email')
                        ->label('TLS-RPT / DMARC Report Email')
                        ->email()
                        ->placeholder('postmaster@example.com'),
                    TextInput::make('bimi_svg_url')
                        ->label('BIMI SVG Logo URL')
                        ->url(),
                    TextInput::make('bimi_vmc_url')
                        ->label('BIMI VMC Certificate URL')
                        ->url(),
                    Toggle::make('fts_enabled')
                        ->label('FTS Flatcurve (Full-Text Search)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('jmap_enabled')
                        ->label('JMAP Protocol')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('caldav_enabled')
                        ->label('CalDAV / CardDAV')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('mailDomain.domain')->label(\App\Support\RivoLang::label('E-Mail-Domain', 'Mail Domain'))->searchable()->sortable(),
                TextColumn::make('dkim_algo')->label('DKIM')->badge()->color('info'),
                IconColumn::make('arc_enabled')->label('ARC')->boolean()->getStateUsing(fn ($record) => $record?->arc_enabled === 'y'),
                TextColumn::make('mta_sts_mode')->label('MTA-STS')->badge()->color(fn (?string $s) => match ($s) {
                    'enforce' => 'success',
                    'testing' => 'warning',
                    default => 'gray',
                }),
                IconColumn::make('dane_enabled')->label('DANE')->boolean()->getStateUsing(fn ($record) => $record?->dane_enabled === 'y'),
                IconColumn::make('fts_enabled')->label('FTS')->boolean()->getStateUsing(fn ($record) => $record?->fts_enabled === 'y'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailDomainSecurities::route('/'),
            'create' => CreateMailDomainSecurity::route('/create'),
            'edit' => EditMailDomainSecurity::route('/{record}/edit'),
        ];
    }
}
