<?php

namespace App\Filament\Resources\MailServerHardenings;

use App\Filament\Resources\MailServerHardenings\Pages\CreateMailServerHardening;
use App\Filament\Resources\MailServerHardenings\Pages\EditMailServerHardening;
use App\Filament\Resources\MailServerHardenings\Pages\ListMailServerHardenings;
use App\Models\MailServerHardening;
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

class MailServerHardeningResource extends Resource
{
    protected static ?string $model = MailServerHardening::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 12;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('mail');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Mailserver-Härtung', 'Mail Server Hardening');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Mailserver-Härtung', 'Mail Server Hardening');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Mailserver-Härtung & Richtlinien', 'Mail Server Hardening');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Mail-Node & Transport-Sicherheit', 'Mail Node & Transport Security'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Mail Server')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('mail'))
                        ->required(),
                    Toggle::make('disable_plaintext_auth')
                        ->label('Disable Plaintext IMAP/POP3 Logins (#6340)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('disable_smtp_auth_port25')
                        ->label('Disable SMTP AUTH on Port 25 (#6341)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('postfix_address_verify')
                        ->label('Postfix Per-Recipient SMTP Probing for Relays (#6912)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                ]),
            Section::make(\App\Support\RivoLang::label('Dovecot-Speicher, Weiterleitung, Quota & DKIM-Rotation', 'Dovecot Storage, Forwarding, Quota & DKIM Rotation'))
                ->columns(2)
                ->schema([
                    Toggle::make('dovecot_zlib_enabled')
                        ->label('Dovecot GZIP Mail Compression (zlib) (#6728)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    Toggle::make('quota_notify_mailbox')
                        ->label(\App\Support\RivoLang::label('Quota-Warnungen direkt an betroffenes Postfach senden', 'Send Quota Warnings Directly to Affected Mailbox (#6707)'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('inherit_alias_spam_policy')
                        ->label('Inherit Destination Mailbox Spam Policy for Aliases (#5441)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('recursive_forwarding_cte')
                        ->label(\App\Support\RivoLang::label('Mehrstufige E-Mail-Weiterleitung (rekursive SQL-CTE)', 'Multi-Level Mail Forwarding via Recursive SQL CTE (#7001)'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                    Toggle::make('mail_borg_backup_enabled')
                        ->label('Enable BorgBackup Deduplication for Mailboxes (#6402)')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(false),
                    TextInput::make('dkim_auto_rotate_days')
                        ->label('Automatic DKIM Key Rotation (Days, 0 = disabled) (#6594)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(365)
                        ->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('server.server_name')->label('Server')->sortable()->searchable(),
                IconColumn::make('disable_plaintext_auth')->label('No Plaintext')->boolean()->getStateUsing(fn ($record) => $record?->disable_plaintext_auth === 'y'),
                IconColumn::make('disable_smtp_auth_port25')->label('No Auth :25')->boolean()->getStateUsing(fn ($record) => $record?->disable_smtp_auth_port25 === 'y'),
                IconColumn::make('dovecot_zlib_enabled')->label('GZIP Mail')->boolean()->getStateUsing(fn ($record) => $record?->dovecot_zlib_enabled === 'y'),
                IconColumn::make('quota_notify_mailbox')->label('Notify Mailbox')->boolean()->getStateUsing(fn ($record) => $record?->quota_notify_mailbox === 'y'),
                IconColumn::make('mail_borg_backup_enabled')->label('Borg Mail')->boolean()->getStateUsing(fn ($record) => $record?->mail_borg_backup_enabled === 'y'),
                TextColumn::make('dkim_auto_rotate_days')->label('DKIM Rotate (d)')->sortable(),
            ])
            ->recordActions([
                Action::make('preview_config')
                    ->label('Preview Config')
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->color('info')
                    ->modalHeading('Generated Postfix & Dovecot Hardening Config')
                    ->modalSubmitAction(false)
                    ->form(fn (MailServerHardening $record): array => [
                        Textarea::make('config_preview')
                            ->label('Generated Snippets')
                            ->default(self::renderSnippets($record))
                            ->rows(16)
                            ->disabled(),
                    ]),
                EditAction::make(),
            ]);
    }

    public static function renderSnippets(MailServerHardening $record): string
    {
        $lines = ["# RivoCP Mail Hardening for Server #{$record->server_id}", ''];
        $lines[] = '# --- Dovecot ---';
        $lines[] = 'auth_allow_cleartext = ' . ($record->disable_plaintext_auth === 'y' ? 'no' : 'yes');
        if ($record->dovecot_zlib_enabled === 'y') {
            $lines[] = 'mail_plugins = $mail_plugins zlib';
            $lines[] = 'zlib_save = gz';
            $lines[] = 'zlib_save_level = 6';
        }
        $lines[] = '';
        $lines[] = '# --- Postfix ---';
        if ($record->disable_smtp_auth_port25 === 'y') {
            $lines[] = 'smtpd_sasl_auth_enable = no # on port 25; enabled on submission (587) & smtps (465)';
        }
        if ($record->postfix_address_verify === 'y') {
            $lines[] = 'smtpd_recipient_restrictions = ..., reject_unverified_recipient';
            $lines[] = 'address_verify_map = btree:$data_directory/verify_cache';
        }
        if ($record->recursive_forwarding_cte === 'y') {
            $lines[] = '';
            $lines[] = '# --- Recursive Multi-Level Forwarding CTE (#7001) ---';
            $lines[] = 'WITH RECURSIVE fwd(target, depth) AS (';
            $lines[] = "  SELECT destination, 1 FROM mail_forwarding WHERE source = '%s' AND active = 'y'";
            $lines[] = '  UNION ALL';
            $lines[] = "  SELECT mf.destination, f.depth + 1 FROM mail_forwarding mf JOIN fwd f ON mf.source = f.target WHERE mf.active = 'y' AND f.depth < 5";
            $lines[] = ') SELECT DISTINCT target FROM fwd;';
        }

        return implode("\n", $lines);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailServerHardenings::route('/'),
            'create' => CreateMailServerHardening::route('/create'),
            'edit' => EditMailServerHardening::route('/{record}/edit'),
        ];
    }
}
