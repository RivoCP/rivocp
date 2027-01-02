<?php

namespace App\Filament\Resources\MailDomains\Schemas;

use App\Livewire\MailDomainArchiveManager;
use App\Livewire\MailDomainDmarcReportsManager;
use App\Livewire\MailDomainEnterpriseToolsManager;
use App\Livewire\MailDomainForwardingsManager;
use App\Livewire\MailDomainLogsQueueManager;
use App\Livewire\MailDomainMailboxesManager;
use App\Livewire\MailDomainRspamdManager;
use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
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
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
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
                                        ->default(true),
                                    TextInput::make('outbound_rate_limit_per_hour')
                                        ->label(RivoLang::label('Versand-Limit pro Stunde (Anti-Spam)', 'Outbound Rate Limit / Hour (Anti-Spam)'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(50000)
                                        ->default(500)
                                        ->suffix('Mails/Std.')
                                        ->helperText(RivoLang::label('Über Rspamd-Ratelimit durchgesetzt (0 = unbegrenzt). Schützt die Server-IP vor Spam-Wellen bei kompromittierten Konten.', 'Enforced via Rspamd ratelimit (0 = unlimited). Protects server IP reputation against compromised accounts.')),
                                ]),
                            Section::make(RivoLang::label('Mail-Client & Zugangsdaten', 'Mail Client & Credentials'))
                                ->description(RivoLang::label('Schnellzugriff auf Webmail, Apple-Profil, IMAP/SMTP-Einstellungen und Autokonfiguration für Thunderbird & Outlook.', 'Quick access to Webmail, Apple profile, IMAP/SMTP settings, and Thunderbird / Outlook auto-configuration.'))
                                ->compact()
                                ->visibleOn('edit')
                                ->schema([
                                    Placeholder::make('mail_client_cards')
                                        ->hiddenLabel()
                                        ->content(function (?MailDomain $record): HtmlString {
                                            if (! $record instanceof MailDomain) {
                                                return new HtmlString('');
                                            }
                                            $dom = (string) $record->domain;
                                            $domEsc = e($dom);
                                            $mailHost = 'mail.' . $dom;
                                            $mailHostEsc = e($mailHost);
                                            $baseOrigin = rtrim((string) config('app.url', url('/')), '/');
                                            $appleUrl = route('rivocp.mail.apple-profile', ['domain' => $dom]);
                                            $tbUrl = $baseOrigin . '/mail/config-v1.1.xml?emailaddress=user@' . rawurlencode($dom);
                                            $olUrl = $baseOrigin . '/autodiscover/autodiscover.xml';
                                            $webmailUrl = $baseOrigin . '/webmail';
                                            $hasWebmail = is_dir('/var/lib/snappymail') || is_dir('/usr/share/roundcube') || is_dir('/var/lib/roundcube') || is_executable('/usr/sbin/sogod');

                                            $copyBlock = implode("\n", [
                                                "E-Mail-Einstellungen ({$dom})",
                                                "Posteingang (IMAP): {$mailHost} | Port 993 (SSL/TLS)",
                                                "Postausgang (SMTP): {$mailHost} | Port 465 (SSL/TLS) oder 587 (STARTTLS)",
                                                "Benutzername: vollständige E-Mail-Adresse (z. B. name@{$dom})",
                                                "Webmail: {$webmailUrl}",
                                                "Apple iOS/macOS Profil: {$appleUrl}",
                                            ]);
                                            $copyBlockJs = e((string) json_encode($copyBlock, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                                            $tbUrlJs = e((string) json_encode($tbUrl, JSON_UNESCAPED_SLASHES));
                                            $olUrlJs = e((string) json_encode($olUrl, JSON_UNESCAPED_SLASHES));
                                            $mailHostJs = e((string) json_encode($mailHost, JSON_UNESCAPED_SLASHES));

                                            $lblQuick = e(RivoLang::label('Webmail & Apple-Profil', 'Webmail & Apple Profile'));
                                            $lblWebmail = e(RivoLang::label('Webmail öffnen', 'Open Webmail'));
                                            $lblApple = e(RivoLang::label('Apple iOS / macOS Profil (.mobileconfig)', 'Apple iOS / macOS Profile (.mobileconfig)'));
                                            $lblCreds = e(RivoLang::label('IMAP / SMTP Zugangsdaten', 'IMAP / SMTP Credentials'));
                                            $lblCopyAll = e(RivoLang::label('Anleitung kopieren', 'Copy Setup Guide'));
                                            $lblCopied = e(RivoLang::label('Kopiert!', 'Copied!'));
                                            $lblAuto = e(RivoLang::label('Autokonfiguration', 'Auto-Configuration'));
                                            $lblUserHint = e(RivoLang::label('Benutzername: vollständige E-Mail-Adresse', 'Username: full email address'));

                                            $webmailLink = $hasWebmail
                                                ? '<a href="/webmail" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:7px 12px;border-radius:8px;font-size:12px;font-weight:600;background:#059669;color:#fff;text-decoration:none;"><i class="fa-solid fa-envelope-open-text"></i> ' . $lblWebmail . ' ↗</a>'
                                                : '';

                                            return new HtmlString(
                                                '<div x-data="{ copied: \'\' }" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:0.85rem;">'
                                                // Card 1: Webmail & Apple
                                                . '<div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.02] p-3.5" style="display:flex;flex-direction:column;justify-content:space-between;gap:0.65rem;">'
                                                . '  <div class="text-xs font-semibold text-gray-800 dark:text-gray-100" style="display:flex;align-items:center;gap:6px;"><i class="fa-solid fa-bolt text-emerald-500"></i> ' . $lblQuick . '</div>'
                                                . '  <div style="display:flex;flex-direction:column;gap:0.45rem;">'
                                                .      $webmailLink
                                                . '    <a href="' . e($appleUrl) . '" style="display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:7px 12px;border-radius:8px;font-size:12px;font-weight:600;background:#18181b;color:#fff;text-decoration:none;"><i class="fa-brands fa-apple"></i> ' . $lblApple . '</a>'
                                                . '  </div>'
                                                . '</div>'

                                                // Card 2: IMAP / SMTP Credentials + Copy Guide
                                                . '<div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.02] p-3.5" style="display:flex;flex-direction:column;justify-content:space-between;gap:0.5rem;">'
                                                . '  <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">'
                                                . '    <span class="text-xs font-semibold text-gray-800 dark:text-gray-100" style="display:inline-flex;align-items:center;gap:6px;"><i class="fa-solid fa-server text-sky-500"></i> ' . $lblCreds . '</span>'
                                                . '    <button type="button" x-on:click="navigator.clipboard.writeText(' . $copyBlockJs . '); copied=\'all\'; setTimeout(()=>copied=\'\',1800)" class="rounded-md border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-2 py-0.5 text-[11px] font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-white/10 cursor-pointer">'
                                                . '      <span x-show="copied !== \'all\'"><i class="fa-regular fa-copy"></i> ' . $lblCopyAll . '</span>'
                                                . '      <span x-show="copied === \'all\'" x-cloak class="text-emerald-600 dark:text-emerald-400"><i class="fa-solid fa-check"></i> ' . $lblCopied . '</span>'
                                                . '    </button>'
                                                . '  </div>'
                                                . '  <div class="text-xs space-y-1 text-gray-700 dark:text-gray-300">'
                                                . '    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;"><span><strong>IMAP:</strong> <code class="font-mono text-[11px]">' . $mailHostEsc . '</code></span><span class="rivo-fa-chip rivo-tone-sky">993 · SSL/TLS</span></div>'
                                                . '    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;"><span><strong>SMTP:</strong> <code class="font-mono text-[11px]">' . $mailHostEsc . '</code></span><span class="rivo-fa-chip rivo-tone-emerald">465 / 587</span></div>'
                                                . '    <div class="text-[11px] text-gray-500 dark:text-gray-400 pt-0.5" style="display:flex;align-items:center;justify-content:space-between;"><span>' . $lblUserHint . '</span>'
                                                . '      <button type="button" x-on:click="navigator.clipboard.writeText(' . $mailHostJs . '); copied=\'host\'; setTimeout(()=>copied=\'\',1500)" class="underline text-[11px] cursor-pointer"><span x-show="copied !== \'host\'">Host copy</span><span x-show="copied === \'host\'" x-cloak>✓</span></button>'
                                                . '    </div>'
                                                . '  </div>'
                                                . '</div>'

                                                // Card 3: Auto-Configuration (Thunderbird & Outlook)
                                                . '<div class="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.02] p-3.5" style="display:flex;flex-direction:column;justify-content:space-between;gap:0.55rem;">'
                                                . '  <div class="text-xs font-semibold text-gray-800 dark:text-gray-100" style="display:flex;align-items:center;gap:6px;"><i class="fa-solid fa-wand-magic-sparkles text-violet-500"></i> ' . $lblAuto . '</div>'
                                                . '  <div style="display:flex;flex-direction:column;gap:0.45rem;" class="text-xs">'
                                                . '    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;" class="rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 px-2.5 py-1.5">'
                                                . '      <span class="font-medium text-gray-800 dark:text-gray-200"><i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> Thunderbird Autoconfig</span>'
                                                . '      <button type="button" x-on:click="navigator.clipboard.writeText(' . $tbUrlJs . '); copied=\'tb\'; setTimeout(()=>copied=\'\',1500)" class="text-[11px] font-medium text-primary-600 dark:text-primary-400 hover:underline cursor-pointer">'
                                                . '        <span x-show="copied !== \'tb\'">URL kopieren</span><span x-show="copied === \'tb\'" x-cloak class="text-emerald-600">✓ ' . $lblCopied . '</span>'
                                                . '      </button>'
                                                . '    </div>'
                                                . '    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;" class="rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 px-2.5 py-1.5">'
                                                . '      <span class="font-medium text-gray-800 dark:text-gray-200"><i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> Outlook Autodiscover</span>'
                                                . '      <button type="button" x-on:click="navigator.clipboard.writeText(' . $olUrlJs . '); copied=\'ol\'; setTimeout(()=>copied=\'\',1500)" class="text-[11px] font-medium text-primary-600 dark:text-primary-400 hover:underline cursor-pointer">'
                                                . '        <span x-show="copied !== \'ol\'">URL kopieren</span><span x-show="copied === \'ol\'" x-cloak class="text-emerald-600">✓ ' . $lblCopied . '</span>'
                                                . '      </button>'
                                                . '    </div>'
                                                . '  </div>'
                                                . '</div>'
                                                . '</div>'
                                            );
                                        }),
                                ]),
                            Section::make(RivoLang::label('Ausgehender SMTP-Relayhost / Smarthost', 'Outbound SMTP Relayhost / Smarthost'))
                                ->description(RivoLang::label('Optionaler authentifizierter SMTP-Relay pro Domain (z. B. bei gesperrtem Port 25 oder externen Transactional-Relays).', 'Optional authenticated SMTP relay per domain (e.g. when port 25 is blocked).'))
                                ->compact()
                                ->columns(3)
                                ->collapsible()
                                ->collapsed(fn ($record): bool => empty($record?->relayhost))
                                ->visible(fn (): bool => \Illuminate\Support\Facades\Schema::hasColumn('mail_domain', 'relayhost'))
                                ->schema([
                                    TextInput::make('relayhost')
                                        ->label(RivoLang::label('Relay-Server ([host]:port)', 'Relay Server ([host]:port)'))
                                        ->placeholder('[smtp.eu.mailgun.org]:587')
                                        ->maxLength(255),
                                    TextInput::make('relayhost_user')
                                        ->label(RivoLang::label('SMTP-Benutzername', 'SMTP Username'))
                                        ->maxLength(191),
                                    TextInput::make('relayhost_pass_encrypted')
                                        ->label(RivoLang::label('SMTP-Passwort (leer = unverändert)', 'SMTP Password (blank = unchanged)'))
                                        ->password()
                                        ->revealable()
                                        ->dehydrated(fn ($state): bool => filled($state))
                                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? \Illuminate\Support\Facades\Crypt::encryptString($state) : null)
                                        ->formatStateUsing(fn (): string => ''),
                                ]),
                            Section::make(RivoLang::label('Mail-DNS-Übersicht (Live-Status)', 'Mail DNS Overview (Live Status)'))
                                ->description(RivoLang::label(
                                    'Automatischer Abgleich aller benötigten Mail-DNS-Einträge (MX, SPF, DKIM, DMARC, MTA-STS, TLS-RPT). Fehlende oder doppelte Einträge lassen sich direkt hier mit einem Klick beheben.',
                                    'Live verification of all required mail DNS records (MX, SPF, DKIM, DMARC, MTA-STS, TLS-RPT). Fix duplicates or add missing entries directly here with one click.'
                                ))
                                ->compact()
                                ->visibleOn('edit')
                                ->headerActions([
                                    Action::make('fix_mail_dns_inline')
                                        ->label(RivoLang::label('Jetzt beheben', 'Fix Now'))
                                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                                        ->color('warning')
                                        ->size('sm')
                                        ->visible(function (?MailDomain $record): bool {
                                            if (! $record instanceof MailDomain) {
                                                return false;
                                            }
                                            $rep = app(AutoMailDnsProvisioner::class)->inspectMailDns($record);

                                            return ((int) ($rep['missing'] ?? 0) > 0) || ((int) ($rep['duplicates'] ?? 0) > 0);
                                        })
                                        ->action(function (?MailDomain $record): void {
                                            if (! $record instanceof MailDomain) {
                                                return;
                                            }
                                            $prov = app(AutoMailDnsProvisioner::class);
                                            $rep = $prov->inspectMailDns($record);
                                            $parts = [];
                                            $errors = [];

                                            if ((int) ($rep['duplicates'] ?? 0) > 0) {
                                                $dedup = $prov->deduplicateMailDns($record);
                                                $removed = (int) ($dedup['removed'] ?? 0);
                                                if ($removed > 0) {
                                                    $parts[] = $removed . ' ' . RivoLang::label('Duplikate bereinigt', 'duplicates cleaned');
                                                }
                                                $errors = array_merge($errors, (array) ($dedup['errors'] ?? []));
                                            }

                                            if ((int) ($rep['missing'] ?? 0) > 0) {
                                                $added = $prov->provisionMissing($record);
                                                $createdCount = count((array) ($added['created'] ?? []));
                                                if ($createdCount > 0) {
                                                    $parts[] = $createdCount . ' ' . RivoLang::label('Einträge angelegt', 'records created');
                                                }
                                                $errors = array_merge($errors, (array) ($added['errors'] ?? []));
                                            }

                                            if (! empty($errors)) {
                                                $parts[] = implode('; ', $errors);
                                            }

                                            Notification::make()
                                                ->title(RivoLang::label('Mail-DNS synchronisiert', 'Mail DNS Synchronized'))
                                                ->body(implode(' · ', $parts) ?: RivoLang::label('Alle Mail-DNS-Einträge sind bereits aktuell.', 'All mail DNS records are up to date.'))
                                                ->color(empty($errors) ? 'success' : 'warning')
                                                ->send();
                                        }),
                                ])
                                ->schema([
                                    Placeholder::make('mail_dns_overview')
                                        ->hiddenLabel()
                                        ->content(function (?MailDomain $record): HtmlString {
                                            if (! $record instanceof MailDomain) {
                                                return new HtmlString('');
                                            }

                                            $rep = app(AutoMailDnsProvisioner::class)->inspectMailDns($record);
                                            $allOk = ((int) $rep['missing'] === 0) && ((int) $rep['duplicates'] === 0);

                                            $srcBadge = $rep['is_cloudflare']
                                                ? '<span class="rivo-fa-badge rivo-tone-amber"><i class="fa-solid fa-cloud"></i> Cloudflare DNS</span>'
                                                : '<span class="rivo-fa-badge rivo-tone-slate"><i class="fa-solid fa-server"></i> Lokal (BIND9)</span>';

                                            $overallBadge = $allOk
                                                ? '<span class="rivo-fa-badge rivo-tone-emerald"><i class="fa-solid fa-circle-check"></i> Alles in Ordnung (' . (int) $rep['present'] . '/' . count($rep['items']) . ')</span>'
                                                : '<span class="rivo-fa-badge rivo-tone-red"><i class="fa-solid fa-triangle-exclamation"></i> Handlungsbedarf (' . (int) $rep['missing'] . ' fehlt · ' . (int) $rep['duplicates'] . ' doppelt)</span>';

                                            $header = '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">'
                                                . $overallBadge
                                                . $srcBadge
                                                . '<span class="rivo-fa-badge rivo-tone-emerald"><i class="fa-solid fa-check"></i> ' . (int) $rep['present'] . ' OK</span>'
                                                . ($rep['missing'] > 0 ? '<span class="rivo-fa-badge rivo-tone-sky"><i class="fa-solid fa-plus"></i> ' . (int) $rep['missing'] . ' Fehlt</span>' : '')
                                                . ($rep['duplicates'] > 0 ? '<span class="rivo-fa-badge rivo-tone-red"><i class="fa-solid fa-copy"></i> ' . (int) $rep['duplicates'] . ' Doppelt</span>' : '')
                                                . '</div>';

                                            $rows = '';
                                            foreach ($rep['items'] as $it) {
                                                $chip = match ($it['status']) {
                                                    'present' => '<span class="rivo-fa-chip rivo-tone-emerald"><i class="fa-solid fa-check"></i> OK</span>',
                                                    'duplicate' => '<span class="rivo-fa-chip rivo-tone-red"><i class="fa-solid fa-triangle-exclamation"></i> Doppelt (' . count($it['existing']) . 'x)</span>',
                                                    default => '<span class="rivo-fa-chip rivo-tone-sky"><i class="fa-solid fa-plus"></i> Fehlt</span>',
                                                };
                                                $val = $it['status'] === 'missing'
                                                    ? 'Soll: ' . (string) $it['proposed']
                                                    : implode(' | ', (array) $it['existing']);

                                                $rows .= '<tr style="border-bottom:1px solid rgba(148,163,184,0.16);">'
                                                    . '<td style="padding:8px 10px 8px 0;white-space:nowrap;font-weight:600;">' . e((string) $it['type']) . '</td>'
                                                    . '<td style="padding:8px 10px;white-space:nowrap;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;">' . e(rtrim((string) $it['name'], '.')) . '</td>'
                                                    . '<td style="padding:8px 10px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:11.5px;color:#64748b;word-break:break-all;">' . e(Str::limit($val, 130)) . '</td>'
                                                    . '<td style="padding:8px 0 8px 10px;text-align:right;white-space:nowrap;">' . $chip . '</td>'
                                                    . '</tr>';
                                            }

                                            $table = '<div style="overflow-x:auto;">'
                                                . '<table style="width:100%;border-collapse:collapse;font-size:12.5px;text-align:left;">'
                                                . '<thead><tr style="border-bottom:1px solid rgba(148,163,184,0.28);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#64748b;">'
                                                . '<th style="padding:6px 10px 6px 0;">Typ</th>'
                                                . '<th style="padding:6px 10px;">Name</th>'
                                                . '<th style="padding:6px 10px;">Aktueller Wert</th>'
                                                . '<th style="padding:6px 0 6px 10px;text-align:right;">Status</th>'
                                                . '</tr></thead>'
                                                . '<tbody>' . $rows . '</tbody>'
                                                . '</table></div>';

                                            return new HtmlString($header . $table);
                                        }),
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
                                        ->disabled(fn (?MailDomain $record): bool => ! ($record instanceof MailDomain) || ! \RivoCP\Mail\Services\MailDeliverabilityAuditService::isDnssecEnabled((string) $record->domain))
                                        ->helperText(function (?MailDomain $record): string {
                                            if (! $record instanceof MailDomain) {
                                                return RivoLang::label('Erfordert aktives DNSSEC (erst nach dem Anlegen prüfbar).', 'Requires active DNSSEC (checked after creation).');
                                            }
                                            if (\RivoCP\Mail\Services\MailDeliverabilityAuditService::isDnssecEnabled((string) $record->domain)) {
                                                return RivoLang::label('DNSSEC aktiv — DANE TLSA (RFC 7672) kann sicher aktiviert werden.', 'DNSSEC active — DANE TLSA (RFC 7672) can be safely enabled.');
                                            }

                                            return RivoLang::label(
                                                'Gesperrt: DNSSEC ist für diese Domain noch nicht aktiv. Aktiviere zuerst DNSSEC (DS-Record beim Registrar), bevor DANE TLSA eingeschaltet wird.',
                                                'Locked: DNSSEC is not active for this domain yet. Enable DNSSEC (DS record at registrar) before enabling DANE TLSA.'
                                            );
                                        })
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

                    Tab::make(RivoLang::label('App-PW & Quarantäne', 'App PW & Quarantine'))
                        ->icon(Heroicon::OutlinedKey)
                        ->visibleOn('edit')
                        ->schema([
                            Section::make(RivoLang::label('Enterprise Mail-Werkzeuge', 'Enterprise Mail Tools'))
                                ->description(RivoLang::label('App-Passwörter, zeitlich begrenzte Wegwerf-Aliasse, Rspamd Spam-Quarantäne und IMAP-Postfach-Sync.', 'App passwords, temporary aliases, Rspamd spam quarantine, and IMAP mailbox sync.'))
                                ->compact()
                                ->schema([
                                    Livewire::make(
                                        MailDomainEnterpriseToolsManager::class,
                                        fn ($record): array => ['record' => $record]
                                    )->key('mail-domain-enterprise-tools-mgr'),
                                ]),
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
