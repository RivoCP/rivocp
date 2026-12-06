<?php

namespace App\Filament\Resources\DnsZones\Tables;

use App\Models\DnsZone;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Services\DnsHealthCheckerService;

class DnsZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $query->withCount('records');
                if (Schema::hasTable('rivo_dns_zone_bindings')) {
                    $query->with(['zoneBinding.provider']);
                }

                return $query;
            })
            ->columns([
                TextColumn::make('origin')
                    ->label('Zone')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('provider_mode')
                    ->label(RivoLang::label('Verwaltung', 'Provider'))
                    ->getStateUsing(function (DnsZone $record): HtmlString {
                        $binding = $record->relationLoaded('zoneBinding') ? $record->zoneBinding : null;
                        if ($binding && $binding->provider?->driver === 'cloudflare') {
                            return WebDomainStatusInspector::renderBadge(
                                'Cloudflare',
                                'fa-solid fa-cloud',
                                'amber',
                                RivoLang::label('Bidirektional mit Cloudflare synchronisiert', 'Bidirectionally synced with Cloudflare')
                            );
                        }

                        return WebDomainStatusInspector::renderBadge(
                            RivoLang::label('Lokal (BIND9)', 'Local (BIND9)'),
                            'fa-solid fa-server',
                            'slate',
                            RivoLang::label('Lokaler BIND9-Nameserver', 'Local BIND9 nameserver')
                        );
                    })
                    ->html(),
                TextColumn::make('records_count')
                    ->label(RivoLang::label('Einträge', 'Records'))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('ns')
                    ->label('Primary NS')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('serial')
                    ->label('Serial')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => strtoupper((string) ($record?->active ?? '')) === 'Y'),
            ])
            ->recordActions([
                Action::make('cf_pull')
                    ->label(RivoLang::label('CF Sync', 'CF Sync'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('warning')
                    ->visible(fn (DnsZone $record): bool => (bool) ($record->zoneBinding && $record->zoneBinding->provider?->driver === 'cloudflare'))
                    ->action(function (DnsZone $record): void {
                        $binding = $record->zoneBinding;
                        if (! $binding || ! $binding->provider) {
                            return;
                        }

                        $res = app(CloudflareDnsDriver::class)->pullZoneRecords($binding->provider, $record, $binding);
                        if ($res['errors'] !== []) {
                            Notification::make()
                                ->title(RivoLang::label('Cloudflare-Abruf fehlgeschlagen', 'Cloudflare pull failed'))
                                ->body(implode('; ', $res['errors']))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(RivoLang::label("Cloudflare synchronisiert ({$res['total']} Einträge)", "Cloudflare synced ({$res['total']} records)"))
                            ->body(RivoLang::label(
                                "Neu: {$res['imported']} · Aktualisiert: {$res['updated']} · Entfernt: {$res['removed']}",
                                "Imported: {$res['imported']} · Updated: {$res['updated']} · Removed: {$res['removed']}"
                            ))
                            ->success()
                            ->send();
                    }),
                Action::make('dns_health_check')
                    ->label('DNS Check')
                    ->icon(Heroicon::OutlinedMagnifyingGlassCircle)
                    ->color('info')
                    ->action(function (DnsZone $record) {
                        $res = app(DnsHealthCheckerService::class)->auditZone($record);
                        if ($res['healthy']) {
                            Notification::make()
                                ->title("DNS OK ({$res['zone']})")
                                ->body('Keine Fehler oder Warnungen gefunden' . ($res['cloudflare_checked'] ? ' (inkl. Cloudflare Live-Check).' : '.'))
                                ->success()
                                ->send();

                            return;
                        }

                        $lines = collect($res['issues'])->take(5)->pluck('message')->implode("\n");
                        Notification::make()
                            ->title("DNS Check: {$res['errors']} Fehler, {$res['warnings']} Warnungen ({$res['fixable']} auto-fixbar)")
                            ->body($lines)
                            ->warning()
                            ->persistent()
                            ->send();
                    }),
                Action::make('dns_auto_fix')
                    ->label('Auto-Fix')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('DNS & Cloudflare 1-Klick Auto-Fix')
                    ->modalDescription('Behebt automatisch doppelte SPF-Records, fehlerhafte TTLs, fehlende DMARC/CAA-Einträge, deaktiviert Cloudflare Orange-Cloud-Proxy auf Mail/FTP-Records und synchronisiert Cloudflare.')
                    ->action(function (DnsZone $record) {
                        $res = app(DnsHealthCheckerService::class)->autoFixZone($record);
                        Notification::make()
                            ->title("DNS Auto-Fix abgeschlossen ({$res['fixed']} behoben)")
                            ->body("Cloudflare synced: {$res['cloudflare_synced']} · Offene Punkte: {$res['remaining_issues']}")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
