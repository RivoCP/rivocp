<?php

namespace App\Filament\Resources\MailDomains\Pages;

use App\Filament\Resources\MailDomains\MailDomainResource;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Mail\Models\MailDomainSecurity;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailTesterService;

class EditMailDomain extends EditRecord
{
    protected static string $resource = MailDomainResource::class;

    /** @var array<string, mixed> */
    protected array $securityPayload = [];

    public function getTitle(): string | Htmlable
    {
        $domain = trim((string) ($this->record?->domain ?? ''));

        return $domain !== '' ? $domain : parent::getTitle();
    }

    public function getSubheading(): string | Htmlable | null
    {
        if (! $this->record) {
            return null;
        }

        $domain = strtolower(trim((string) $this->record->domain));
        $hasDkim = ($this->record->dkim ?? 'n') === 'y' && filled($this->record->dkim_public);
        $mailboxes = MailUser::query()->where('email', 'like', '%@' . $domain)->count();
        $forwards = MailForwarding::query()
            ->where(fn ($q) => $q->where('source', 'like', '%@' . $domain)->orWhere('source', '@' . $domain))
            ->count();

        $parts = [
            WebDomainStatusInspector::renderBadge(
                $hasDkim ? 'DKIM aktiv' : 'DKIM fehlt',
                $hasDkim ? 'fa-solid fa-key' : 'fa-solid fa-triangle-exclamation',
                $hasDkim ? 'emerald' : 'amber'
            )->toHtml(),
            WebDomainStatusInspector::renderBadge(
                $mailboxes . ' ' . RivoLang::label('Postfächer', 'Mailboxes'),
                'fa-solid fa-inbox',
                'sky'
            )->toHtml(),
            WebDomainStatusInspector::renderBadge(
                $forwards . ' ' . RivoLang::label('Weiterleitungen', 'Forwards'),
                'fa-solid fa-share',
                'slate'
            )->toHtml(),
        ];

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">' . implode('', $parts) . '</div>');
    }

    protected function getHeaderActions(): array
    {
        $auditCache = null;
        $getReport = function () use (&$auditCache): ?array {
            if (! $this->record) {
                return null;
            }
            if ($auditCache === null) {
                $auditCache = app(AutoMailDnsProvisioner::class)->inspectMailDns($this->record);
            }

            return $auditCache;
        };

        return [
            Action::make('auto_provision_mail_dns')
                ->label(RivoLang::label('Mail-DNS prüfen & einrichten', 'Audit & Provision Mail DNS'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('info')
                ->modalWidth('2xl')
                ->modalHeading(fn (): string => RivoLang::label(
                    'Mail-DNS-Abgleich: ' . (string) ($this->record?->domain ?? ''),
                    'Mail DNS Audit: ' . (string) ($this->record?->domain ?? '')
                ))
                ->modalDescription(RivoLang::label(
                    'Abgleich gegen das aktive DNS (Cloudflare / BIND9). Vorhandene Einträge werden niemals überschrieben oder doppelt angelegt.',
                    'Diff against live DNS (Cloudflare / BIND9). Existing records are never overwritten or duplicated.'
                ))
                ->modalContent(function () use ($getReport): HtmlString {
                    $rep = $getReport();
                    if (! $rep) {
                        return new HtmlString('');
                    }

                    $srcBadge = $rep['is_cloudflare']
                        ? '<span class="rivo-fa-badge rivo-tone-amber"><i class="fa-solid fa-cloud"></i> Cloudflare DNS</span>'
                        : '<span class="rivo-fa-badge rivo-tone-slate"><i class="fa-solid fa-server"></i> Lokal (BIND9)</span>';

                    $summary = '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">'
                        . $srcBadge
                        . '<span class="rivo-fa-badge rivo-tone-emerald"><i class="fa-solid fa-circle-check"></i> ' . (int) $rep['present'] . ' Vorhanden</span>'
                        . '<span class="rivo-fa-badge rivo-tone-sky"><i class="fa-solid fa-plus"></i> ' . (int) $rep['missing'] . ' Fehlt</span>'
                        . ($rep['duplicates'] > 0 ? '<span class="rivo-fa-badge rivo-tone-red"><i class="fa-solid fa-triangle-exclamation"></i> ' . (int) $rep['duplicates'] . ' Doppelt</span>' : '')
                        . '</div>';

                    $rows = '';
                    foreach ($rep['items'] as $it) {
                        $badge = match ($it['status']) {
                            'present' => '<span class="rivo-fa-chip rivo-tone-emerald"><i class="fa-solid fa-check"></i> Vorhanden</span>',
                            'duplicate' => '<span class="rivo-fa-chip rivo-tone-red"><i class="fa-solid fa-triangle-exclamation"></i> Doppelt (' . count($it['existing']) . 'x)</span>',
                            default => '<span class="rivo-fa-chip rivo-tone-sky"><i class="fa-solid fa-plus"></i> Wird angelegt</span>',
                        };
                        $val = $it['status'] === 'missing'
                            ? $it['proposed']
                            : implode(' | ', $it['existing']);
                        $rows .= '<div style="display:flex;flex-direction:column;gap:4px;padding:9px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.24);font-size:12.5px;">'
                            . '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">'
                            . '<div><strong>' . e($it['type']) . '</strong> <code style="font-size:12px;">' . e(rtrim($it['name'], '.')) . '</code></div>'
                            . $badge
                            . '</div>'
                            . '<div style="color:#64748b;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:11.5px;word-break:break-all;">' . e(\Illuminate\Support\Str::limit($val, 140)) . '</div>'
                            . '</div>';
                    }

                    return new HtmlString($summary . '<div style="display:flex;flex-direction:column;gap:7px;max-height:380px;overflow-y:auto;">' . $rows . '</div>');
                })
                ->form(function () use ($getReport): array {
                    $rep = $getReport();
                    if (! $rep || (int) ($rep['duplicates'] ?? 0) <= 0) {
                        return [];
                    }

                    $fields = [];
                    foreach ($rep['items'] as $it) {
                        if (($it['status'] ?? '') !== 'duplicate') {
                            continue;
                        }
                        $recs = (array) ($it['existing_records'] ?? []);
                        if (count($recs) < 2) {
                            continue;
                        }
                        $options = [];
                        foreach ($recs as $r) {
                            $options[(string) $r['id']] = (string) $r['data'];
                        }
                        $fieldKey = 'keep_' . md5((string) $it['key']);
                        $fields[] = Radio::make($fieldKey)
                            ->label(RivoLang::label(
                                "Duplikat bereinigen — welchen Eintrag für {$it['type']} " . rtrim($it['name'], '.') . ' behalten?',
                                "Deduplicate — which record to keep for {$it['type']} " . rtrim($it['name'], '.') . '?'
                            ))
                            ->options($options)
                            ->default((string) array_key_first($options))
                            ->required();
                    }

                    return $fields;
                })
                ->modalSubmitAction(function (Action $action) use ($getReport) {
                    $rep = $getReport();
                    $missing = (int) ($rep['missing'] ?? 0);
                    $dups = (int) ($rep['duplicates'] ?? 0);
                    if ($missing <= 0 && $dups <= 0) {
                        return false;
                    }

                    if ($missing > 0 && $dups > 0) {
                        return $action
                            ->label(RivoLang::label("{$missing} anlegen & {$dups} Duplikat(e) bereinigen", "Create {$missing} & Deduplicate {$dups}"))
                            ->color('warning');
                    }

                    if ($dups > 0) {
                        return $action
                            ->label(RivoLang::label("Duplikate bereinigen ({$dups})", "Deduplicate ({$dups})"))
                            ->color('warning');
                    }

                    return $action
                        ->label(RivoLang::label("Fehlende {$missing} Einträge anlegen", "Create {$missing} Missing Record(s)"))
                        ->color('success');
                })
                ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close'))
                ->action(function (array $data) use ($getReport): void {
                    if (! $this->record) {
                        return;
                    }
                    $provisioner = app(AutoMailDnsProvisioner::class);
                    $rep = $getReport();
                    $created = 0;
                    $deleted = 0;
                    $isCf = (bool) ($rep['is_cloudflare'] ?? false);

                    if ((int) ($rep['missing'] ?? 0) > 0) {
                        $res = $provisioner->provisionMissing($this->record);
                        $created = (int) $res['created'];
                        $isCf = (bool) $res['is_cloudflare'];
                    }

                    if ((int) ($rep['duplicates'] ?? 0) > 0) {
                        $keepMap = [];
                        foreach ((array) ($rep['items'] ?? []) as $it) {
                            if (($it['status'] ?? '') !== 'duplicate') {
                                continue;
                            }
                            $fieldKey = 'keep_' . md5((string) $it['key']);
                            if (! empty($data[$fieldKey])) {
                                $keepMap[(string) $it['key']] = (int) $data[$fieldKey];
                            }
                        }
                        $dedup = $provisioner->deduplicateMailDns($this->record, $keepMap);
                        $deleted = (int) $dedup['deleted'];
                        $isCf = $isCf || (bool) $dedup['is_cloudflare'];
                    }

                    Notification::make()
                        ->title(RivoLang::label('Mail-DNS aktualisiert', 'Mail DNS updated'))
                        ->body(RivoLang::label(
                            "Neu angelegt: {$created} · Duplikate entfernt: {$deleted}" . ($isCf ? ' · Mit Cloudflare synchronisiert.' : '.'),
                            "Created: {$created} · Duplicates removed: {$deleted}" . ($isCf ? ' · Synced to Cloudflare.' : '.')
                        ))
                        ->success()
                        ->send();
                }),
            Action::make('mail_tester_check')
                ->label('Mail-Tester')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->modalHeading(fn (): string => RivoLang::label(
                    'Mail-Tester.com Zustellbarkeits-Check: ' . (string) ($this->record?->domain ?? ''),
                    'Mail-Tester.com Deliverability Check: ' . (string) ($this->record?->domain ?? '')
                ))
                ->modalDescription(RivoLang::label(
                    'Sendet eine echte, DKIM-signierte Test-E-Mail über Postfix + Rspamd an deine Mail-Tester-Adresse und ruft den Live-Score über die Mail-Tester JSON-API ab.',
                    'Sends a real DKIM-signed test email via Postfix + Rspamd to your Mail-Tester inbox and fetches the live /10 score via the Mail-Tester JSON API.'
                ))
                ->form(function (): array {
                    $domain = strtolower(trim((string) ($this->record?->domain ?? '')));
                    $mailboxes = $domain !== ''
                        ? MailUser::query()
                            ->where('email', 'like', '%@' . $domain)
                            ->orderBy('email')
                            ->pluck('email', 'email')
                            ->all()
                        : [];

                    if ($mailboxes === [] && $domain !== '') {
                        $mailboxes["postmaster@{$domain}"] = "postmaster@{$domain}";
                    }

                    return [
                        Select::make('from_email')
                            ->label(RivoLang::label('Absender-Postfach', 'Sender Mailbox'))
                            ->options($mailboxes)
                            ->default(array_key_first($mailboxes))
                            ->required(),
                        TextInput::make('mail_tester_target')
                            ->label(RivoLang::label('Mail-Tester-Adresse oder API-Benutzername', 'Mail-Tester Address or API Username'))
                            ->placeholder('test-abc123@srv1.mail-tester.com')
                            ->helperText(RivoLang::label(
                                'Entweder eine Adresse von https://www.mail-tester.com einfügen ODER deinen Mail-Tester-Benutzernamen (z. B. "goover") für automatische Adressen.',
                                'Paste an address from https://www.mail-tester.com OR enter your Mail-Tester API username (e.g. "goover") to auto-generate a unique inbox.'
                            ))
                            ->required(),
                        Toggle::make('fetch_json_score')
                            ->label(RivoLang::label('Auf JSON-API-Score warten (nur mit Mail-Tester API-Konto)', 'Wait for JSON API score (Mail-Tester API account only)'))
                            ->default(false),
                    ];
                })
                ->modalSubmitActionLabel(RivoLang::label('Testmail sofort senden', 'Send Test Email Now'))
                ->action(function (array $data): void {
                    if (! $this->record) {
                        return;
                    }

                    $service = app(MailTesterService::class);
                    $domain = strtolower(trim((string) $this->record->domain));
                    $from = (string) ($data['from_email'] ?? '');
                    $rawTarget = trim((string) ($data['mail_tester_target'] ?? ''));

                    $target = str_contains($rawTarget, '@')
                        ? $rawTarget
                        : $service->generateAddressForUsername($rawTarget);

                    $send = $service->sendTestEmail($from, $target, $domain);
                    if (! $send['ok']) {
                        Notification::make()
                            ->title(RivoLang::label('Testmail fehlgeschlagen', 'Test email failed'))
                            ->body($send['message'])
                            ->danger()
                            ->send();

                        return;
                    }

                    $report = ['ok' => false, 'score' => null, 'summary' => '', 'report_url' => $send['report_url']];
                    if (! empty($data['fetch_json_score'])) {
                        sleep(3);
                        $report = $service->fetchReport($target, app()->getLocale());
                    }
                    $reportUrl = $report['report_url'] ?? $send['report_url'];

                    $notification = Notification::make()
                        ->title($report['ok'] && $report['score'] !== null
                            ? "Mail-Tester Score: {$report['score']} / 10"
                            : RivoLang::label('Testmail sofort versendet', 'Test email sent immediately'))
                        ->body($report['ok']
                            ? $report['summary']
                            : $send['message'])
                        ->status($report['ok'] && ($report['score'] ?? 0) >= 9.0
                            ? 'success'
                            : ($report['ok'] ? 'warning' : 'success'))
                        ->persistent();

                    if ($reportUrl) {
                        $notification->actions([
                            Action::make('open_mail_tester_report')
                                ->label(RivoLang::label('Vollständigen Bericht öffnen', 'Open Full Report'))
                                ->url($reportUrl, shouldOpenInNewTab: true)
                                ->button(),
                        ]);
                    }

                    $notification->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $sec = Schema::hasTable('rivo_mail_domain_security')
            ? MailDomainSecurity::withoutGlobalScopes()->where('mail_domain_id', (int) $this->record->domain_id)->first()
            : null;

        $dnsCheck = app(AutoMailDnsProvisioner::class)->inspectMailDns($this->record);
        $data['sec_arc_enabled'] = ($sec?->arc_enabled ?? 'y') === 'y';
        $data['sec_dane_enabled'] = ($sec?->dane_enabled ?? 'n') === 'y';
        $data['sec_mta_sts_mode'] = (string) ($sec?->mta_sts_mode ?? 'testing');
        $data['sec_dmarc_policy'] = (string) ($dnsCheck['dmarc_policy'] ?: ($sec?->dmarc_policy ?? 'quarantine'));

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->securityPayload = [
            'arc_enabled' => ! empty($data['sec_arc_enabled']) ? 'y' : 'n',
            'dane_enabled' => ! empty($data['sec_dane_enabled']) ? 'y' : 'n',
            'mta_sts_mode' => (string) ($data['sec_mta_sts_mode'] ?? 'testing'),
            'dmarc_policy' => (string) ($data['sec_dmarc_policy'] ?? 'quarantine'),
        ];

        unset(
            $data['dkim_key_bits'],
            $data['sec_arc_enabled'],
            $data['sec_dane_enabled'],
            $data['sec_mta_sts_mode'],
            $data['sec_dmarc_policy'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        if (! Schema::hasTable('rivo_mail_domain_security') || $this->securityPayload === []) {
            return;
        }

        MailDomainSecurity::withoutGlobalScopes()->updateOrCreate(
            ['mail_domain_id' => (int) $this->record->domain_id],
            $this->securityPayload
        );
    }
}
