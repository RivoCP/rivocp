<?php

namespace App\Filament\Resources\WebDomains\Tables;

use App\Models\RivoUser;
use App\Models\ServerPhp;
use App\Models\WebDomain;
use App\Services\DatalogService;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\FileManager\Services\FileManagerSsoService;
use RuntimeException;

class WebDomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->modifyQueryUsing(function (Builder $query): Builder {
                $relations = ['serverPhp', 'parentDomain'];
                if (Schema::hasTable('rivo_web_site_profiles')) {
                    $relations[] = Schema::hasTable('rivo_certificates')
                        ? 'siteProfile.certificate'
                        : 'siteProfile';
                }

                return $query
                    ->with($relations)
                    ->orderByRaw('COALESCE((SELECT p.domain FROM web_domain AS p WHERE p.domain_id = web_domain.parent_domain_id LIMIT 1), web_domain.domain) ASC')
                    ->orderByRaw("CASE WHEN web_domain.type = 'vhost' THEN 0 ELSE 1 END ASC")
                    ->orderBy('web_domain.domain', 'asc');
            })
            ->columns([
                TextColumn::make('domain')
                    ->label('Domain')
                    ->formatStateUsing(fn ($record): HtmlString => WebDomainStatusInspector::renderDomainCell($record))
                    ->html()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('php_version_label')
                    ->label(RivoLang::label('PHP / Stack', 'PHP / Stack'))
                    ->getStateUsing(function (WebDomain $record): HtmlString {
                        $info = WebDomainStatusInspector::resolvePhpInfo($record);

                        return WebDomainStatusInspector::renderBadge($info['label'], $info['icon'], $info['tone'], $info['tooltip']);
                    })
                    ->html(),
                TextColumn::make('ssl_validity')
                    ->label(RivoLang::label('SSL-Zertifikat', 'SSL Certificate'))
                    ->getStateUsing(function (WebDomain $record): HtmlString {
                        $ssl = WebDomainStatusInspector::resolveSslInfo($record);

                        return WebDomainStatusInspector::renderBadge($ssl['label'], $ssl['icon'], $ssl['tone'], $ssl['tooltip'], $ssl['sublabel']);
                    })
                    ->html()
                    ->action(
                        Action::make('inspect_ssl_certificate')
                            ->modalHeading(fn (WebDomain $record): string => RivoLang::label('Live-SSL-Status: ', 'Live SSL Status: ') . $record->domain)
                            ->modalWidth('lg')
                            ->modalContent(function (WebDomain $record): HtmlString {
                                $domain = strtolower(rtrim(trim((string) ($record->domain ?? '')), '.'));
                                WebDomainStatusInspector::clearLiveTlsCache($domain);
                                $live = WebDomainStatusInspector::probeLiveTlsCertificate($domain);
                                $ssl = WebDomainStatusInspector::resolveSslInfo($record);
                                $resolvedIp = $domain !== '' ? (@gethostbyname($domain) ?: '—') : '—';
                                if ($resolvedIp === $domain) {
                                    $resolvedIp = '— (DNS nicht auflösbar)';
                                }

                                $status = (string) ($live['status'] ?? 'unreachable');
                                $statusColor = match ($status) {
                                    'valid' => '#10b981',
                                    'expired', 'invalid' => '#ef4444',
                                    default => '#f59e0b',
                                };
                                $statusText = match ($status) {
                                    'valid' => RivoLang::label('✓ Gültig (CA & Hostname verifiziert)', '✓ Valid (CA & Hostname verified)'),
                                    'expired' => RivoLang::label('✗ Abgelaufen', '✗ Expired'),
                                    'invalid' => RivoLang::label('✗ Ungültig / Falsches Zertifikat', '✗ Invalid / Mismatched Certificate'),
                                    default => RivoLang::label('⏳ Kein Live-Zertifikat auf Port 443 erreichbar', '⏳ No live certificate reachable on port 443'),
                                };
                                $expStr = ! empty($live['expires_at']) ? date('d.m.Y H:i', (int) $live['expires_at']) . ' UTC' : '—';
                                $daysStr = $ssl['days_remaining'] !== null ? ($ssl['days_remaining'] . ' ' . RivoLang::label('Tage', 'days')) : '—';
                                $reason = trim((string) ($live['reason'] ?? ''));

                                $reasonBanner = $reason !== ''
                                    ? '<div style="margin-bottom:14px;padding:12px 14px;border-radius:8px;border:1px solid rgba(239,68,68,0.4);background:rgba(239,68,68,0.1);color:#ef4444;font-size:13px;font-weight:600;">'
                                        . e(RivoLang::label('Ursache: ', 'Reason: ') . $reason)
                                        . '</div>'
                                    : '';

                                return new HtmlString(
                                    $reasonBanner
                                    . '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">'
                                    . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">Status</div><div style="font-weight:700;margin-top:2px;color:' . $statusColor . ';">' . e($statusText) . '</div></div>'
                                    . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">' . e(RivoLang::label('Restlaufzeit', 'Remaining')) . '</div><div style="font-weight:700;margin-top:2px;">' . e($daysStr) . '</div></div>'
                                    . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">' . e(RivoLang::label('Aussteller', 'Issuer')) . '</div><div style="font-weight:700;margin-top:2px;">' . e((string) ($live['issuer'] ?: '—')) . '</div></div>'
                                    . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">' . e(RivoLang::label('Gültig bis', 'Valid Until')) . '</div><div style="font-weight:700;margin-top:2px;">' . e($expStr) . '</div></div>'
                                    . '<div style="border:1px solid rgba(148,163,184,0.24);border-radius:8px;padding:10px;grid-column:span 2;"><div style="font-size:11px;color:#71717a;text-transform:uppercase;">DNS A-Record</div><div style="font-weight:600;margin-top:2px;font-family:ui-monospace,monospace;font-size:12.5px;">' . e($domain . ' → ' . $resolvedIp) . '</div></div>'
                                    . '</div>'
                                );
                            })
                            ->modalSubmitActionLabel(RivoLang::label("Let's Encrypt jetzt anfordern / erneuern", "Request / Renew Let's Encrypt Now"))
                            ->action(function (WebDomain $record): void {
                                $record->ssl = 'y';
                                $record->ssl_letsencrypt = 'y';
                                $record->save();

                                app(DatalogService::class)->record(
                                    table: 'web_domain',
                                    action: 'u',
                                    primaryField: 'domain_id',
                                    primaryId: (int) $record->domain_id,
                                    oldRecord: $record->toArray(),
                                    newRecord: $record->toArray(),
                                    serverId: max(1, (int) ($record->server_id ?: 1)),
                                );

                                WebDomainStatusInspector::clearLiveTlsCache((string) $record->domain);

                                Notification::make()
                                    ->title(RivoLang::label("Let's Encrypt für {$record->domain} gestartet", "Let's Encrypt queued for {$record->domain}"))
                                    ->body(RivoLang::label(
                                        'rivocpd stellt das Zertifikat jetzt aus und lädt NGINX neu (dauert ca. 5–15 Sekunden).',
                                        'rivocpd is now issuing the certificate and reloading NGINX (takes ~5–15 seconds).'
                                    ))
                                    ->success()
                                    ->send();
                            })
                    ),
                TextColumn::make('active_features')
                    ->label(RivoLang::label('Sicherheit', 'Security'))
                    ->getStateUsing(fn (WebDomain $record): HtmlString => WebDomainStatusInspector::renderSecurityChipsHtml($record))
                    ->html(),
                TextColumn::make('hd_quota')
                    ->label(RivoLang::label('Speicher', 'Quota'))
                    ->formatStateUsing(function ($state): HtmlString {
                        $text = (int) $state < 0
                            ? RivoLang::label('Unbegrenzt', 'Unlimited')
                            : ($state . ' MB');

                        return WebDomainStatusInspector::renderBadge($text, 'fa-solid fa-hard-drive', 'slate');
                    })
                    ->html()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'vhost' => 'Website (vhost)',
                        'vhostsubdomain' => 'Vhost Subdomain',
                        'vhostalias' => 'Vhost Alias',
                        'alias' => 'Alias',
                        'subdomain' => 'Subdomain',
                    ]),
                SelectFilter::make('server_php_id')
                    ->label('PHP Version')
                    ->options(fn () => [0 => 'System Default'] + ServerPhp::query()->where('active', 'y')->orderBy('sortprio')->pluck('name', 'server_php_id')->all()),
                SelectFilter::make('active')
                    ->options([
                        'y' => 'Active',
                        'n' => 'Inactive',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Website bearbeiten', 'Edit Website')),
                Action::make('open_filemanager')
                    ->label(RivoLang::label('Dateimanager', 'File Manager'))
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->color('info')
                    ->iconButton()
                    ->tooltip(RivoLang::label('Dateimanager öffnen', 'Open File Manager'))
                    ->action(function (WebDomain $record) {
                        /** @var RivoUser|null $user */
                        $user = auth()->user();
                        if (! $user) {
                            return null;
                        }
                        try {
                            $sso = app(FileManagerSsoService::class)->issueForDomain($record, $user, request()->ip());

                            return redirect()->away($sso['launch_url']);
                        } catch (RuntimeException $e) {
                            Notification::make()
                                ->title(RivoLang::label('Dateimanager nicht konfiguriert', 'File Manager not configured'))
                                ->body($e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
                Action::make('visit_site')
                    ->label(RivoLang::label('Öffnen', 'Visit'))
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('gray')
                    ->iconButton()
                    ->tooltip(RivoLang::label('Website im neuen Tab öffnen', 'Open website in new tab'))
                    ->url(fn (WebDomain $record): string => 'https://' . ltrim((string) $record->domain, '/'), shouldOpenInNewTab: true),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Website löschen', 'Delete Website')),
            ]);
    }
}
