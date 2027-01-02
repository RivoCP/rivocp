<?php

namespace App\Filament\Resources\MailDomains\Tables;

use App\Filament\Resources\MailForwardings\MailForwardingResource;
use App\Filament\Resources\MailUsers\MailUserResource;
use App\Models\MailDomain;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailDeliverabilityAuditService;

class MailDomainsTable
{
    /** @var array<string, int>|null */
    private static ?array $mailboxCountsCache = null;

    /** @var array<string, int>|null */
    private static ?array $aliasCountsCache = null;

    public static function configure(Table $table): Table
    {
        self::$mailboxCountsCache = null;
        self::$aliasCountsCache = null;

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('security'))
            ->columns([
                TextColumn::make('domain')
                    ->label(RivoLang::label('E-Mail-Domain', 'Mail Domain'))
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mailboxes_summary')
                    ->label(RivoLang::label('Postfächer & Aliase', 'Mailboxes & Aliases'))
                    ->getStateUsing(function (MailDomain $record): HtmlString {
                        $dom = strtolower(trim((string) $record->domain));
                        $mbCount = self::mailboxCountFor($dom);
                        $alCount = self::aliasCountFor($dom);

                        $mbUrl = e(MailUserResource::getUrl('index', ['search' => '@' . $dom]));
                        $alUrl = e(MailForwardingResource::getUrl('index', ['search' => '@' . $dom]));

                        $mbLabel = $mbCount === 1
                            ? RivoLang::label('1 Postfach', '1 Mailbox')
                            : RivoLang::label("{$mbCount} Postfächer", "{$mbCount} Mailboxes");
                        $mbTone = $mbCount > 0 ? 'rivo-tone-sky' : 'rivo-tone-slate';

                        $html = '<div style="display:inline-flex;flex-wrap:wrap;align-items:center;gap:0.35rem;vertical-align:middle;line-height:1;">';
                        $html .= '<a href="' . $mbUrl . '" class="rivo-fa-chip ' . $mbTone . '" style="text-decoration:none;display:inline-flex;align-items:center;" title="' . e(RivoLang::label("Postfächer von {$dom} öffnen", "Open mailboxes for {$dom}")) . '">';
                        $html .= '<i class="fa-solid fa-inbox"></i><span>' . e($mbLabel) . '</span></a>';

                        if ($alCount > 0) {
                            $alLabel = $alCount === 1
                                ? RivoLang::label('1 Alias', '1 Alias')
                                : RivoLang::label("{$alCount} Aliase", "{$alCount} Aliases");
                            $html .= '<a href="' . $alUrl . '" class="rivo-fa-chip rivo-tone-indigo" style="text-decoration:none;display:inline-flex;align-items:center;" title="' . e(RivoLang::label("Weiterleitungen von {$dom} öffnen", "Open forwardings for {$dom}")) . '">';
                            $html .= '<i class="fa-solid fa-share"></i><span>' . e($alLabel) . '</span></a>';
                        }

                        $html .= '</div>';

                        return new HtmlString($html);
                    })
                    ->html(),
                TextColumn::make('security_features')
                    ->label(RivoLang::label('Sicherheit', 'Security'))
                    ->getStateUsing(function (MailDomain $record): HtmlString {
                        $chips = [];
                        $sec = $record->security;

                        if ($record->dkim === 'y' && trim((string) $record->dkim_public) !== '') {
                            $bits = (int) ($record->dkim_key_bits ?: 2048);
                            $chips[] = self::chip('DKIM', 'fa-key', 'emerald', "DKIM aktiv ({$bits}-Bit)");
                        } elseif ($record->dkim === 'y') {
                            $chips[] = self::chip('DKIM!', 'fa-triangle-exclamation', 'amber', RivoLang::label('DKIM aktiviert, aber Schlüssel fehlt', 'DKIM enabled but key missing'));
                        }

                        $mtaSts = strtolower((string) ($sec?->mta_sts_mode ?: ''));
                        if ($mtaSts === 'enforce') {
                            $chips[] = self::chip('MTA-STS', 'fa-shield-halved', 'emerald', 'MTA-STS: enforce (Striktes TLS)');
                        } elseif ($mtaSts === 'testing') {
                            $chips[] = self::chip('MTA-STS', 'fa-shield-halved', 'amber', 'MTA-STS: testing (Reporting)');
                        }

                        $dmarc = strtolower((string) ($sec?->dmarc_policy ?: ''));
                        if (in_array($dmarc, ['reject', 'quarantine', 'none'], true)) {
                            $dTone = $dmarc === 'none' ? 'sky' : 'emerald';
                            $chips[] = self::chip('DMARC', 'fa-envelope-circle-check', $dTone, "DMARC Policy: p={$dmarc}");
                        }

                        $dane = self::cachedDaneStatus($record);
                        $chips[] = self::chip('DANE', 'fa-certificate', $dane['ok'] ? 'emerald' : 'red', $dane['tooltip']);

                        if (($sec?->arc_enabled ?? 'n') === 'y') {
                            $chips[] = self::chip('ARC', 'fa-link', 'teal', 'ARC Signing aktiv');
                        }

                        if (trim((string) ($sec?->tls_rpt_email ?? '')) !== '') {
                            $chips[] = self::chip('TLS-RPT', 'fa-file-shield', 'cyan', 'TLS-RPT: ' . $sec->tls_rpt_email);
                        }

                        if (trim((string) ($sec?->bimi_svg_url ?? '')) !== '') {
                            $chips[] = self::chip('BIMI', 'fa-award', 'violet', 'BIMI Brand Logo aktiv');
                        }

                        if (empty($chips)) {
                            return new HtmlString('<span class="rivo-fa-chip rivo-tone-slate"><i class="fa-regular fa-circle"></i><span>' . e(RivoLang::label('Standard', 'Basic')) . '</span></span>');
                        }

                        return new HtmlString('<div style="display:inline-flex;flex-wrap:wrap;gap:0.3rem;align-items:center;">' . implode('', $chips) . '</div>');
                    })
                    ->html(),
                TextColumn::make('mail_dns_status')
                    ->label(RivoLang::label('Mail-DNS', 'Mail DNS'))
                    ->getStateUsing(function (MailDomain $record): HtmlString {
                        $summary = self::cachedMailDnsStatus($record);
                        $missing = (int) ($summary['missing'] ?? 0);
                        $dup = (int) ($summary['duplicate'] ?? 0);
                        $details = (string) ($summary['tooltip'] ?? '');

                        if ($dup > 0) {
                            $label = $missing > 0
                                ? RivoLang::label("{$dup} Konflikt · {$missing} fehlt", "{$dup} conflict · {$missing} missing")
                                : RivoLang::label("{$dup} DNS-Konflikt", "{$dup} DNS conflict");

                            return new HtmlString(
                                '<span class="rivo-fa-chip rivo-tone-red" style="cursor:pointer;" title="' . e($details) . '">'
                                . '<i class="fa-solid fa-triangle-exclamation"></i><span>' . e($label) . '</span></span>'
                            );
                        }

                        if ($missing > 0) {
                            $label = $missing === 1
                                ? RivoLang::label('1 Eintrag fehlt', '1 record missing')
                                : RivoLang::label("{$missing} Einträge fehlen", "{$missing} records missing");

                            return new HtmlString(
                                '<span class="rivo-fa-chip rivo-tone-amber" style="cursor:pointer;" title="' . e($details) . '">'
                                . '<i class="fa-solid fa-circle-exclamation"></i><span>' . e($label) . '</span></span>'
                            );
                        }

                        return new HtmlString(
                            '<span class="rivo-fa-chip rivo-tone-emerald" title="' . e(RivoLang::label('Alle Mail-DNS-Einträge (MX, SPF, DKIM, DMARC, MTA-STS) vollständig', 'All Mail DNS records (MX, SPF, DKIM, DMARC, MTA-STS) valid')) . '">'
                            . '<i class="fa-solid fa-circle-check"></i><span>' . e(RivoLang::label('DNS OK', 'DNS OK')) . '</span></span>'
                        );
                    })
                    ->action(
                        Action::make('inspect_mail_dns_inline')
                            ->modalWidth('3xl')
                            ->modalHeading(fn (MailDomain $record): string => RivoLang::label(
                                "Mail-DNS & Deliverability: {$record->domain}",
                                "Mail DNS & Deliverability: {$record->domain}"
                            ))
                            ->modalContent(function (MailDomain $record): HtmlString {
                                Cache::forget('rivocp:mail_dns_status:' . $record->domain_id);
                                $svc = app(MailDeliverabilityAuditService::class);

                                return $svc->renderHtmlReport($svc->audit($record));
                            })
                            ->modalSubmitActionLabel(RivoLang::label('Fehlende DNS-Einträge jetzt reparieren', 'Fix Missing DNS Records Now'))
                            ->modalSubmitAction(fn ($action, MailDomain $record) => $action
                                ->color('success')
                                ->icon(Heroicon::OutlinedSparkles)
                                ->visible(fn (): bool => (self::cachedMailDnsStatus($record)['missing'] ?? 0) > 0)
                            )
                            ->action(function (MailDomain $record): void {
                                $res = app(AutoMailDnsProvisioner::class)->provision($record);
                                Cache::forget('rivocp:mail_dns_status:' . $record->domain_id);

                                Notification::make()
                                    ->title(RivoLang::label("Mail-DNS für {$record->domain} repariert", "Mail DNS repaired for {$record->domain}"))
                                    ->body("PTR: {$res['mail_server_ptr']} · Lokal: {$res['local_dns_upserted']} · Cloudflare: {$res['cloudflare_synced']}")
                                    ->success()
                                    ->send();
                            })
                            ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close'))
                    )
                    ->html(),
                TextColumn::make('mail_ssl')
                    ->label(RivoLang::label('SSL / Mail-TLS', 'SSL / Mail TLS'))
                    ->getStateUsing(function (MailDomain $record): HtmlString {
                        $ssl = WebDomainStatusInspector::resolveMailSslInfo($record);

                        return WebDomainStatusInspector::renderBadge($ssl['label'], $ssl['icon'], $ssl['tone'], $ssl['tooltip'], $ssl['sublabel']);
                    })
                    ->html(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->active === 'y'),
                TextColumn::make('server_id')
                    ->label('Server ID')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(RivoLang::label('Bearbeiten', 'Edit')),
                ActionGroup::make([
                    Action::make('create_mailbox')
                        ->label(RivoLang::label('Neues Postfach anlegen', 'Create New Mailbox'))
                        ->icon(Heroicon::OutlinedPlusCircle)
                        ->color('info')
                        ->url(fn (MailDomain $record): string => MailUserResource::getUrl('create', ['domain' => strtolower(trim((string) $record->domain))])),
                    Action::make('deliverability_score')
                        ->label(RivoLang::label('Zustellbarkeits-Score', 'Deliverability Score'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('gray')
                        ->modalWidth('3xl')
                        ->modalHeading(fn (MailDomain $record): string => RivoLang::label(
                            "Mail-Deliverability-Audit: {$record->domain}",
                            "Mail Deliverability Audit: {$record->domain}"
                        ))
                        ->modalContent(function (MailDomain $record): HtmlString {
                            $svc = app(MailDeliverabilityAuditService::class);

                            return $svc->renderHtmlReport($svc->audit($record));
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close')),
                    Action::make('enable_mta_sts')
                        ->label('MTA-STS konfigurieren')
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->color('success')
                        ->modalHeading('1-Klick MTA-STS & TLS-RPT (RFC 8461)')
                        ->modalDescription('Erstellt automatisch DNS-Records (mta-sts CNAME, _mta-sts TXT, _smtp._tls TXT), synchronisiert Cloudflare (falls gebunden) und provisioniert https://mta-sts.<domain>/.well-known/mta-sts.txt inkl. SSL via rivocpd.')
                        ->form([
                            Select::make('mode')
                                ->label('MTA-STS Modus')
                                ->options([
                                    'testing' => 'Testing (Empfohlen zum Start — nur Reporting)',
                                    'enforce' => 'Enforce (Striktes TLS erzwingen)',
                                    'none' => 'Deaktivieren (none)',
                                ])
                                ->default(fn (MailDomain $record): string => (string) ($record->security?->mta_sts_mode ?: 'testing'))
                                ->required(),
                            TextInput::make('tls_rpt_email')
                                ->label('TLS-RPT Report-E-Mail (optional)')
                                ->placeholder(fn (MailDomain $record): string => 'postmaster@' . $record->domain)
                                ->default(fn (MailDomain $record): ?string => $record->security?->tls_rpt_email)
                                ->email(),
                        ])
                        ->action(function (MailDomain $record, array $data) {
                            $res = app(AutoMailDnsProvisioner::class)->enableMtaSts(
                                domain: $record,
                                mode: (string) ($data['mode'] ?? 'testing'),
                                reportEmail: $data['tls_rpt_email'] ?? null,
                            );
                            Cache::forget('rivocp:mail_dns_status:' . $record->domain_id);

                            Notification::make()
                                ->title("MTA-STS ({$res['mode']}) aktiviert")
                                ->body("Policy: {$res['policy_url']} · DNS: {$res['local_dns_upserted']} · Cloudflare: {$res['cloudflare_synced']}")
                                ->success()
                                ->send();
                        }),
                    Action::make('auto_provision_dns')
                        ->label('Auto DKIM & DNS')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalDescription('Generates a 2048-bit DKIM keypair (if missing) and provisions MX (central PTR), SPF, DKIM, DMARC, MTA-STS & TLS-RPT into DNS (and pushes to Cloudflare if bound).')
                        ->action(function (MailDomain $record) {
                            $res = app(AutoMailDnsProvisioner::class)->provision($record);
                            Cache::forget('rivocp:mail_dns_status:' . $record->domain_id);

                            Notification::make()
                                ->title('Mail DNS & DKIM provisioned')
                                ->body("PTR: {$res['mail_server_ptr']} · Local DNS: {$res['local_dns_upserted']} · Cloudflare synced: {$res['cloudflare_synced']}")
                                ->success()
                                ->send();
                        }),
                    Action::make('check_dkim_dns')
                        ->label(RivoLang::label('DKIM-DNS prüfen', 'Check DKIM DNS'))
                        ->icon(Heroicon::OutlinedMagnifyingGlassCircle)
                        ->color('gray')
                        ->action(function (MailDomain $record) {
                            $selector = $record->dkim_selector ?: 'default';
                            $host = "{$selector}._domainkey.{$record->domain}";
                            $records = @dns_get_record($host, DNS_TXT);
                            $found = is_array($records) && collect($records)->contains(fn ($r) => str_contains((string) ($r['txt'] ?? ''), 'v=DKIM1'));

                            if ($found) {
                                Notification::make()->title("DKIM DNS OK ({$host})")->success()->send();
                            } else {
                                Notification::make()->title("DKIM DNS Missing ({$host})")->body('No valid v=DKIM1 TXT record resolved via public DNS.')->warning()->send();
                            }
                        }),
                ])
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->tooltip(RivoLang::label('Weitere Aktionen', 'More Actions')),
            ]);
    }

    private static function chip(string $label, string $faIcon, string $tone, string $tooltip): string
    {
        return '<span class="rivo-fa-chip rivo-tone-' . e($tone) . '" title="' . e($tooltip) . '">'
            . '<i class="fa-solid ' . e($faIcon) . '"></i><span>' . e($label) . '</span></span>';
    }

    /**
     * Live-checked DANE / TLSA status (cached 5 min) — green when enabled & DNSSEC active,
     * red with actionable error tooltip otherwise.
     *
     * @return array{ok: bool, tooltip: string}
     */
    private static function cachedDaneStatus(MailDomain $record): array
    {
        $enabled = ($record->security?->dane_enabled ?? 'n') === 'y';
        $dom = strtolower(trim((string) $record->domain));
        $key = 'rivocp:mail_dane_status:' . $record->domain_id . ':' . ($enabled ? 'y' : 'n');

        return Cache::remember($key, now()->addMinutes(5), function () use ($enabled, $dom): array {
            $dnssec = false;
            try {
                $dnssec = app(MailDeliverabilityAuditService::class)->isDnssecEnabled($dom);
            } catch (\Throwable) {
                $dnssec = false;
            }

            if ($enabled && $dnssec) {
                return [
                    'ok' => true,
                    'tooltip' => RivoLang::label(
                        "DANE / TLSA aktiv & DNSSEC für {$dom} verifiziert",
                        "DANE / TLSA active & DNSSEC verified for {$dom}"
                    ),
                ];
            }

            if ($enabled && ! $dnssec) {
                return [
                    'ok' => false,
                    'tooltip' => RivoLang::label(
                        "Fehler: DANE ist aktiviert, aber DNSSEC ist für {$dom} nicht aktiv — TLSA-Records werden von Mailservern ignoriert.",
                        "Error: DANE is enabled, but DNSSEC is not active for {$dom} — TLSA records are ignored by mail servers."
                    ),
                ];
            }

            if ($dnssec) {
                return [
                    'ok' => false,
                    'tooltip' => RivoLang::label(
                        "DANE / TLSA nicht aktiviert (DNSSEC ist für {$dom} aktiv — unter Bearbeiten → DKIM & Sicherheit aktivieren).",
                        "DANE / TLSA not enabled (DNSSEC is active for {$dom} — enable under Edit → DKIM & Security)."
                    ),
                ];
            }

            return [
                'ok' => false,
                'tooltip' => RivoLang::label(
                    "DANE / TLSA nicht aktiv: DNSSEC ist für {$dom} nicht aktiviert (zuerst beim DNS-Provider/Registrar aktivieren).",
                    "DANE / TLSA inactive: DNSSEC is not enabled for {$dom} (enable DNSSEC at your DNS provider/registrar first)."
                ),
            ];
        });
    }

    /**
     * @return array{missing: int, duplicate: int, tooltip: string}
     */
    private static function cachedMailDnsStatus(MailDomain $record): array
    {
        $key = 'rivocp:mail_dns_status:' . $record->domain_id;

        return Cache::remember($key, now()->addMinutes(5), function () use ($record): array {
            try {
                $rep = app(AutoMailDnsProvisioner::class)->inspectMailDns($record);
                $missing = 0;
                $dup = 0;
                $notes = [];
                foreach ($rep['items'] ?? [] as $it) {
                    $st = (string) ($it['status'] ?? '');
                    if ($st === 'duplicate') {
                        $dup++;
                        $notes[] = 'Doppelt: ' . ($it['label'] ?? $it['type'] ?? 'DNS');
                    } elseif ($st === 'missing') {
                        $missing++;
                        $notes[] = 'Fehlt: ' . ($it['label'] ?? $it['type'] ?? 'DNS');
                    }
                }

                return [
                    'missing' => $missing,
                    'duplicate' => $dup,
                    'tooltip' => $notes !== []
                        ? implode(' · ', $notes) . ' — ' . RivoLang::label('Klicken für Details', 'Click for details')
                        : RivoLang::label('Alle Mail-DNS-Einträge vorhanden', 'All Mail DNS records present'),
                ];
            } catch (\Throwable) {
                return ['missing' => 0, 'duplicate' => 0, 'tooltip' => ''];
            }
        });
    }

    private static function mailboxCountFor(string $domain): int
    {
        if (self::$mailboxCountsCache === null) {
            self::$mailboxCountsCache = [];
            try {
                foreach (DB::table('mail_user')->pluck('email') as $email) {
                    $parts = explode('@', strtolower(trim((string) $email)), 2);
                    if (isset($parts[1]) && $parts[1] !== '') {
                        self::$mailboxCountsCache[$parts[1]] = (self::$mailboxCountsCache[$parts[1]] ?? 0) + 1;
                    }
                }
            } catch (\Throwable) {
                // ignore if table unavailable in isolated test
            }
        }

        return self::$mailboxCountsCache[$domain] ?? 0;
    }

    private static function aliasCountFor(string $domain): int
    {
        if (self::$aliasCountsCache === null) {
            self::$aliasCountsCache = [];
            try {
                foreach (DB::table('mail_forwarding')->pluck('source') as $src) {
                    $parts = explode('@', strtolower(trim((string) $src)), 2);
                    if (isset($parts[1]) && $parts[1] !== '') {
                        self::$aliasCountsCache[$parts[1]] = (self::$aliasCountsCache[$parts[1]] ?? 0) + 1;
                    }
                }
            } catch (\Throwable) {
                // ignore if table unavailable in isolated test
            }
        }

        return self::$aliasCountsCache[$domain] ?? 0;
    }
}
