<?php

namespace App\Filament\Resources\MailDomains\Schemas;

use App\Livewire\MailDomainArchiveManager;
use App\Livewire\MailDomainDmarcReportsManager;
use App\Livewire\MailDomainForwardingsManager;
use App\Livewire\MailDomainLogsQueueManager;
use App\Livewire\MailDomainMailboxesManager;
use App\Livewire\MailDomainRspamdManager;
use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class MailDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('MailDomain')
                ->vertical()
                ->columnSpanFull()
                ->extraAttributes(['class' => 'rivo-website-tabs'])
                ->tabs([
                    Tab::make(RivoLang::label('Domain & Basis', 'Domain & General'))
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->schema([
                            Section::make(RivoLang::label('E-Mail-Domain', 'Mail Domain'))
                                ->description(RivoLang::label('Server-Zuordnung, Domain-Name und Aktivierungsstatus.', 'Server assignment, domain name, and active status.'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('server_id')
                                        ->label('Mail-Server')
                                        ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                                        ->default(1)
                                        ->required(),
                                    TextInput::make('domain')
                                        ->label('E-Mail-Domain')
                                        ->placeholder('example.com')
                                        ->required()
                                        ->maxLength(255),
                                    Toggle::make('active')
                                        ->label(RivoLang::label('E-Mail-Domain aktiv', 'Mail Domain active'))
                                        ->helperText(RivoLang::label('Deaktivierte Domains nehmen keine E-Mails mehr an.', 'Inactive domains stop accepting incoming mail.'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true)
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Postfächer', 'Mailboxes'))
                        ->icon(Heroicon::OutlinedInboxStack)
                        ->badge(function ($record): ?int {
                            if (! $record instanceof MailDomain) {
                                return null;
                            }
                            $domain = strtolower(trim((string) $record->domain));

                            return MailUser::query()->where('email', 'like', '%@' . $domain)->count();
                        })
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                MailDomainMailboxesManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('mail-domain-mailboxes-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Weiterleitungen', 'Forwards & Aliases'))
                        ->icon(Heroicon::OutlinedArrowRightCircle)
                        ->badge(function ($record): ?int {
                            if (! $record instanceof MailDomain) {
                                return null;
                            }
                            $domain = strtolower(trim((string) $record->domain));

                            return MailForwarding::query()
                                ->where(fn ($q) => $q->where('source', 'like', '%@' . $domain)->orWhere('source', '@' . $domain))
                                ->count();
                        })
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                MailDomainForwardingsManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('mail-domain-forwardings-mgr'),
                        ]),

                    Tab::make(RivoLang::label('DKIM & Sicherheit', 'DKIM & Security'))
                        ->icon(Heroicon::OutlinedKey)
                        ->schema([
                            Section::make(RivoLang::label('DKIM-Signierung (Rspamd)', 'DKIM Signing (Rspamd)'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Toggle::make('dkim')
                                        ->label(RivoLang::label('DKIM-Signierung aktiv', 'DKIM Signing enabled'))
                                        ->formatStateUsing(fn ($state): bool => $state === 'y' || $state === true)
                                        ->dehydrateStateUsing(fn ($state): string => $state ? 'y' : 'n')
                                        ->default(true),
                                    TextInput::make('dkim_selector')
                                        ->label('DKIM Selector')
                                        ->default('default')
                                        ->maxLength(63),
                                    Select::make('dkim_key_bits')
                                        ->label(RivoLang::label('DKIM Schlüssellänge', 'DKIM Key Size'))
                                        ->options([
                                            1024 => RivoLang::label('1024 Bit (Legacy-DNS)', '1024-bit (Legacy DNS)'),
                                            2048 => RivoLang::label('2048 Bit (Empfohlen / Standard)', '2048-bit (Recommended / Default)'),
                                            4096 => RivoLang::label('4096 Bit (Maximale Sicherheit)', '4096-bit (Maximum Security)'),
                                        ])
                                        ->default(2048)
                                        ->formatStateUsing(fn ($state): int => (int) ($state ?: 2048))
                                        ->live()
                                        ->dehydrated(true)
                                        ->columnSpanFull(),
                                    Textarea::make('dkim_public')
                                        ->label('DKIM Public Key')
                                        ->rows(5)
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->helperText(RivoLang::label(
                                            'Wird beim Erstellen automatisch in der gewählten Schlüssellänge generiert. Falls leer oder zur Rotation auf „DKIM-Schlüssel generieren“ klicken.',
                                            'Automatically generated with the chosen key size on create. If empty or to rotate, click "Generate DKIM Key".'
                                        ))
                                        ->hintAction(
                                            Action::make('generate_dkim_key')
                                                ->label(RivoLang::label('DKIM-Schlüssel generieren', 'Generate DKIM Key'))
                                                ->icon(Heroicon::OutlinedKey)
                                                ->visible(fn (?MailDomain $record): bool => $record !== null)
                                                ->action(function (?MailDomain $record, Get $get, Set $set): void {
                                                    if (! $record instanceof MailDomain) {
                                                        return;
                                                    }

                                                    $bits = (int) ($get('dkim_key_bits') ?: 2048);
                                                    $record->dkim_private = '';
                                                    $record->dkim_public = '';
                                                    $res = app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($record, $bits);
                                                    $record->refresh();

                                                    $set('dkim', true);
                                                    $set('dkim_selector', $record->dkim_selector ?: 'default');
                                                    $set('dkim_public', (string) $record->dkim_public);

                                                    Notification::make()
                                                        ->title(RivoLang::label("{$res['bits']}-Bit DKIM-Schlüssel generiert", "{$res['bits']}-bit DKIM Key Generated"))
                                                        ->body("Selector: {$res['selector']}._domainkey.{$record->domain}")
                                                        ->success()
                                                        ->send();
                                                })
                                        )
                                        ->columnSpanFull(),
                                ]),
                            Section::make(RivoLang::label('Erweiterte Mail-Sicherheit (ARC · DANE · MTA-STS)', 'Advanced Mail Security (ARC · DANE · MTA-STS)'))
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Toggle::make('sec_arc_enabled')
                                        ->label('ARC Signing (RFC 8617)')
                                        ->default(true),
                                    Toggle::make('sec_dane_enabled')
                                        ->label('DANE TLSA')
                                        ->default(false),
                                    Select::make('sec_mta_sts_mode')
                                        ->label('MTA-STS Modus')
                                        ->options([
                                            'none' => RivoLang::label('Deaktiviert', 'Disabled'),
                                            'testing' => 'Testing (Report Only)',
                                            'enforce' => 'Enforce (Strict TLS)',
                                        ])
                                        ->default('testing'),
                                    Select::make('sec_dmarc_policy')
                                        ->label('DMARC Policy')
                                        ->options([
                                            'none' => 'none (Monitoring)',
                                            'quarantine' => 'quarantine (Empfohlen)',
                                            'reject' => 'reject (Strikt)',
                                        ])
                                        ->helperText(function (?MailDomain $record): string {
                                            if (! $record instanceof MailDomain) {
                                                return RivoLang::label('Wird beim DNS-Abgleich geprüft.', 'Checked during DNS sync.');
                                            }
                                            $info = app(AutoMailDnsProvisioner::class)->inspectMailDns($record);
                                            if (! empty($info['dmarc_live'])) {
                                                $src = $info['is_cloudflare'] ? 'Cloudflare / DNS' : 'DNS';

                                                return RivoLang::label(
                                                    "✓ Bereits in {$src} aktiv: {$info['dmarc_live']} (wird nicht doppelt angelegt)",
                                                    "✓ Already active in {$src}: {$info['dmarc_live']} (will not be duplicated)"
                                                );
                                            }

                                            return RivoLang::label(
                                                'Noch kein _dmarc TXT-Eintrag im DNS vorhanden — über „Mail-DNS prüfen & einrichten“ anlegbar.',
                                                'No _dmarc TXT record in DNS yet — can be added via "Audit & Provision Mail DNS".'
                                            );
                                        })
                                        ->default('quarantine'),
                                ]),
                            Section::make(RivoLang::label('DMARC-Report-Auswertung (RUA)', 'DMARC Report Analytics (RUA)'))
                                ->compact()
                                ->visibleOn('edit')
                                ->schema([
                                    Livewire::make(
                                        MailDomainDmarcReportsManager::class,
                                        fn ($record): array => ['record' => $record]
                                    )->key('mail-domain-dmarc-reports-mgr'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Spamfilter (Rspamd)', 'Spamfilter (Rspamd)'))
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                MailDomainRspamdManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('mail-domain-rspamd-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Archivierung (GoBD)', 'Archiving (Compliance)'))
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                MailDomainArchiveManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('mail-domain-archive-mgr'),
                        ]),

                    Tab::make(RivoLang::label('Logs & Warteschlange', 'Logs & Queue'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->visibleOn('edit')
                        ->schema([
                            Livewire::make(
                                MailDomainLogsQueueManager::class,
                                fn ($record): array => ['record' => $record]
                            )->key('mail-domain-logs-queue-mgr'),
                        ]),
                ]),
        ]);
    }
}
