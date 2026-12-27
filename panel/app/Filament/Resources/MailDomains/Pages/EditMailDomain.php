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
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Mail\Models\MailDomainSecurity;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;
use RivoCP\Mail\Services\MailDeliverabilityAuditService;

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
            Action::make('deliverability_audit')
                ->label(RivoLang::label('Deliverability-Score', 'Deliverability Score'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->modalWidth('3xl')
                ->modalHeading(fn (): string => RivoLang::label(
                    'Mail-Deliverability-Audit: ' . (string) ($this->record?->domain ?? ''),
                    'Mail Deliverability Audit: ' . (string) ($this->record?->domain ?? '')
                ))
                ->modalDescription(RivoLang::label(
                    'Live-Prüfung: MX, SPF, kryptografischer DKIM-Abgleich, DMARC, rDNS/HELO, Mail-TLS, MTA-STS, TLS-RPT, DANE/TLSA & 8 DNSBL-Blacklists.',
                    'Live check: MX, SPF, cryptographic DKIM key-pair match, DMARC, rDNS/HELO, Mail TLS, MTA-STS, TLS-RPT, DANE/TLSA & 8 DNSBL blacklists.'
                ))
                ->modalContent(function (): HtmlString {
                    if (! $this->record) {
                        return new HtmlString('');
                    }
                    $svc = app(MailDeliverabilityAuditService::class);

                    return $svc->renderHtmlReport($svc->audit($this->record));
                })
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close')),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['active', 'dkim'] as $ynCol) {
            if (array_key_exists($ynCol, $data)) {
                $data[$ynCol] = ($data[$ynCol] === 'y' || $data[$ynCol] === true || $data[$ynCol] === 1);
            }
        }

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
        foreach (['active', 'dkim'] as $ynCol) {
            if (array_key_exists($ynCol, $data)) {
                $data[$ynCol] = ($data[$ynCol] === true || $data[$ynCol] === 'y' || $data[$ynCol] === 1 || $data[$ynCol] === '1') ? 'y' : 'n';
            }
        }

        $wantDane = ! empty($data['sec_dane_enabled']);
        if ($wantDane && $this->record && ! \RivoCP\Mail\Services\MailDeliverabilityAuditService::isDnssecEnabled((string) $this->record->domain)) {
            $wantDane = false;
            Notification::make()
                ->title(RivoLang::label('DANE TLSA erfordert DNSSEC', 'DANE TLSA requires DNSSEC'))
                ->body(RivoLang::label(
                    "Für {$this->record->domain} ist noch kein aktives DNSSEC erkannt worden. Bitte erst DNSSEC beim DNS-Provider & Registrar aktivieren.",
                    "No active DNSSEC was detected for {$this->record->domain}. Please enable DNSSEC at your DNS provider & registrar first."
                ))
                ->warning()
                ->send();
        }

        $this->securityPayload = [
            'arc_enabled' => ! empty($data['sec_arc_enabled']) ? 'y' : 'n',
            'dane_enabled' => $wantDane ? 'y' : 'n',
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
