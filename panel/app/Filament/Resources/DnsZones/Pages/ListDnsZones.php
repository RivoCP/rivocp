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
                ->label(RivoLang::label('Aus Cloudflare importieren', 'Import from Cloudflare'))
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('warning')
                ->visible($hasCloudflare)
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

                    $res = app(CloudflareDnsDriver::class)->importAllZones($provider);

                    if ($res['zones'] === 0) {
                        Notification::make()
                            ->title(RivoLang::label('Keine Cloudflare-Zonen gefunden', 'No Cloudflare zones found'))
                            ->body(RivoLang::label('Bitte API-Token-Berechtigungen (Zone:Read, DNS:Edit) prüfen.', 'Please check API token permissions (Zone:Read, DNS:Edit).'))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(RivoLang::label(
                            "{$res['zones']} Cloudflare-Zone(n) & {$res['records']} DNS-Einträge geladen",
                            "Imported {$res['zones']} Cloudflare zone(s) & {$res['records']} DNS records"
                        ))
                        ->body(implode(', ', $res['zone_names']))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
