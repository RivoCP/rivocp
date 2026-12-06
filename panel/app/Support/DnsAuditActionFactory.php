<?php

namespace App\Support;

use App\Models\DnsZone;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use RivoCP\Dns\Services\DnsHealthCheckerService;

/**
 * Reusable 2-step "Inspect first, then confirm Auto-Fix" Filament Action for any DnsZone.
 * Never mutates DNS records before presenting the live audit report to the user.
 */
final class DnsAuditActionFactory
{
    /**
     * @param  Closure(mixed): ?DnsZone  $resolveZone
     */
    public static function make(Closure $resolveZone, string $name = 'dns_audit_and_fix'): Action
    {
        $auditCache = [];

        $runAudit = static function ($record) use ($resolveZone, &$auditCache): ?array {
            $zone = $resolveZone($record);
            if (! $zone) {
                return null;
            }
            $key = (int) $zone->id;
            if (! array_key_exists($key, $auditCache)) {
                $auditCache[$key] = [
                    'zone' => $zone,
                    'report' => app(DnsHealthCheckerService::class)->auditZone($zone),
                ];
            }

            return $auditCache[$key];
        };

        return Action::make($name)
            ->label(RivoLang::label('DNS prüfen & Auto-Fix', 'DNS Audit & Auto-Fix'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('info')
            ->modalWidth('2xl')
            ->modalHeading(function ($record) use ($runAudit): string {
                $ctx = $runAudit($record);
                $zoneName = $ctx ? rtrim((string) $ctx['zone']->origin, '.') : '';

                return RivoLang::label("DNS-Prüfung: {$zoneName}", "DNS Audit: {$zoneName}");
            })
            ->modalDescription(RivoLang::label(
                'Ergebnis der Live-Prüfung. Änderungen werden erst nach Ihrer expliziten Bestätigung ausgeführt.',
                'Live audit report. Changes are only applied after your explicit confirmation.'
            ))
            ->modalContent(function ($record) use ($runAudit): HtmlString {
                $ctx = $runAudit($record);
                if (! $ctx) {
                    return new HtmlString('<p style="color:#64748b;font-size:13px;">Keine DNS-Zone gefunden.</p>');
                }

                $res = $ctx['report'];
                $cfNote = ! empty($res['cloudflare_checked'])
                    ? '<span class="rivo-fa-badge rivo-tone-amber"><i class="fa-solid fa-cloud"></i> Cloudflare Live-Check</span>'
                    : '<span class="rivo-fa-badge rivo-tone-slate"><i class="fa-solid fa-server"></i> Lokal (BIND9)</span>';

                if (! empty($res['healthy'])) {
                    return new HtmlString(
                        '<div style="display:flex;flex-direction:column;gap:12px;">'
                        . '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">' . $cfNote . '</div>'
                        . '<div style="display:flex;align-items:center;gap:10px;padding:14px 16px;border-radius:10px;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.28);color:#047857;font-weight:600;font-size:14px;">'
                        . '<i class="fa-solid fa-circle-check" style="font-size:18px;"></i>'
                        . '<span>' . e(RivoLang::label('Alles in Ordnung — es wurden keine DNS-Fehler oder Warnungen gefunden.', 'All good — no DNS errors or warnings were found.')) . '</span>'
                        . '</div></div>'
                    );
                }

                $summary = '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">'
                    . $cfNote
                    . '<span class="rivo-fa-badge rivo-tone-red"><i class="fa-solid fa-circle-xmark"></i> ' . (int) $res['errors'] . ' ' . e(RivoLang::label('Fehler', 'Errors')) . '</span>'
                    . '<span class="rivo-fa-badge rivo-tone-amber"><i class="fa-solid fa-triangle-exclamation"></i> ' . (int) $res['warnings'] . ' ' . e(RivoLang::label('Warnungen', 'Warnings')) . '</span>'
                    . '<span class="rivo-fa-badge rivo-tone-emerald"><i class="fa-solid fa-wand-magic-sparkles"></i> ' . (int) $res['fixable'] . ' ' . e(RivoLang::label('Auto-fixbar', 'Auto-fixable')) . '</span>'
                    . '</div>';

                $rows = '';
                foreach ((array) ($res['issues'] ?? []) as $issue) {
                    $isErr = ($issue['severity'] ?? 'warning') === 'error';
                    $icon = $isErr
                        ? '<i class="fa-solid fa-circle-xmark" style="color:#dc2626;margin-top:2px;"></i>'
                        : '<i class="fa-solid fa-triangle-exclamation" style="color:#d97706;margin-top:2px;"></i>';
                    $fixBadge = ! empty($issue['fixable'])
                        ? '<span class="rivo-fa-chip rivo-tone-emerald" style="flex-shrink:0;"><i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Fix</span>'
                        : '<span class="rivo-fa-chip rivo-tone-slate" style="flex-shrink:0;">' . e(RivoLang::label('Manuell', 'Manual')) . '</span>';

                    $rows .= '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:8px;border:1px solid rgba(148,163,184,0.25);font-size:13px;">'
                        . '<div style="display:flex;align-items:flex-start;gap:8px;">' . $icon . '<span>' . e((string) ($issue['message'] ?? '')) . '</span></div>'
                        . $fixBadge
                        . '</div>';
                }

                return new HtmlString($summary . '<div style="display:flex;flex-direction:column;gap:8px;max-height:360px;overflow-y:auto;">' . $rows . '</div>');
            })
            ->modalSubmitAction(function (Action $action, $record) use ($runAudit) {
                $ctx = $runAudit($record);
                $fixable = (int) ($ctx['report']['fixable'] ?? 0);
                if ($fixable <= 0) {
                    return false;
                }

                return $action
                    ->label(RivoLang::label("Auto-Fix ausführen ({$fixable})", "Run Auto-Fix ({$fixable})"))
                    ->color('success');
            })
            ->modalCancelActionLabel(RivoLang::label('Schließen', 'Close'))
            ->action(function ($record) use ($resolveZone): void {
                $zone = $resolveZone($record);
                if (! $zone) {
                    return;
                }

                $res = app(DnsHealthCheckerService::class)->autoFixZone($zone);
                Notification::make()
                    ->title(RivoLang::label("DNS Auto-Fix abgeschlossen ({$res['fixed']} behoben)", "DNS Auto-Fix complete ({$res['fixed']} fixed)"))
                    ->body(RivoLang::label(
                        "Cloudflare synchronisiert: {$res['cloudflare_synced']} · Offene Punkte: {$res['remaining_issues']}",
                        "Cloudflare synced: {$res['cloudflare_synced']} · Remaining issues: {$res['remaining_issues']}"
                    ))
                    ->success()
                    ->send();
            });
    }
}
