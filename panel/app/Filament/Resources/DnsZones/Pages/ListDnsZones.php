<?php

namespace App\Filament\Resources\DnsZones\Pages;

use App\Filament\Resources\DnsZones\DnsZoneResource;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;

class ListDnsZones extends ListRecords
{
    protected static string $resource = DnsZoneResource::class;

    protected function getHeaderActions(): array
    {
        $hasCloudflare = Schema::hasTable('rivo_dns_providers')
            && DnsProvider::query()->where('driver', 'cloudflare')->where('active', 'y')->exists();

        return [
            Action::make('import_from_cloudflare')
                ->label(RivoLang::label('Cloudflare-Domains synchronisieren', 'Sync Managed Cloudflare Domains'))
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('warning')
                ->visible($hasCloudflare)
                ->modalDescription(RivoLang::label(
                    'Importiert und aktualisiert ausschließlich DNS-Zonen & Einträge für Domains, die auf diesem Server angelegt wurden (Websites, E-Mail-Domains oder bestehende DNS-Zonen).',
                    'Imports and refreshes only DNS zones & records for domains that are actually created on this server (Websites, Mail Domains, or existing DNS Zones).'
                ))
                ->form([
                    Select::make('provider_id')
                        ->label(RivoLang::label('Cloudflare-Anbieter', 'Cloudflare Provider'))
                        ->options(fn () => DnsProvider::query()
                            ->where('driver', 'cloudflare')
                            ->where('active', 'y')
                            ->pluck('name', 'id')
                            ->all())
                        ->default(fn () => DnsProvider::query()
                            ->where('driver', 'cloudflare')
                            ->where('active', 'y')
                            ->value('id'))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $provider = DnsProvider::query()->find((int) ($data['provider_id'] ?? 0));
                    if (! $provider) {
                        return;
                    }

                    $res = app(CloudflareDnsDriver::class)->importManagedZones($provider);

                    if ($res['zones'] === 0) {
                        Notification::make()
                            ->title(RivoLang::label('Keine passenden Cloudflare-Zonen gefunden', 'No matching Cloudflare zones found'))
                            ->body(RivoLang::label('Keine der auf diesem Server angelegten Domains wurde in Cloudflare gefunden.', 'None of the domains created on this server were found in Cloudflare.'))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(RivoLang::label(
                            "{$res['zones']} Server-Domain(s) & {$res['records']} DNS-Einträge synchronisiert",
                            "Synced {$res['zones']} server domain(s) & {$res['records']} DNS records"
                        ))
                        ->body(implode(', ', $res['zone_names']) . ($res['skipped'] > 0 ? " ({$res['skipped']} andere Account-Zonen übersprungen)" : ''))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
