<?php

namespace App\Filament\Resources\DnsZones\Tables;

use App\Models\DnsZone;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\Dns\Services\DnsHealthCheckerService;

class DnsZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('origin')
                    ->label('Zone')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ns')
                    ->label('Primary NS')
                    ->searchable(),
                TextColumn::make('mbox')
                    ->label('Email')
                    ->toggleable(),
                TextColumn::make('serial')
                    ->label('Serial')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => strtoupper((string) $record->active) === 'Y'),
            ])
            ->recordActions([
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
            ]);
    }
}
