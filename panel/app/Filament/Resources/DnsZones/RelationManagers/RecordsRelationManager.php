<?php

namespace App\Filament\Resources\DnsZones\RelationManagers;

use App\Filament\Resources\DnsRecords\Schemas\DnsRecordForm;
use App\Filament\Resources\DnsRecords\Tables\DnsRecordsTable;
use App\Models\DnsZone;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;

class RecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'records';

    protected static ?string $title = 'DNS-Einträge';

    public function form(Schema $schema): Schema
    {
        return DnsRecordForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return DnsRecordsTable::configure($table)
            ->headerActions([
                Action::make('pull_cloudflare_records')
                    ->label(RivoLang::label('Von Cloudflare aktualisieren', 'Refresh from Cloudflare'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('warning')
                    ->visible(function (): bool {
                        /** @var DnsZone|null $zone */
                        $zone = $this->getOwnerRecord();
                        if (! $zone || ! DbSchema::hasTable('rivo_dns_zone_bindings')) {
                            return false;
                        }

                        return (bool) $zone->zoneBinding()->whereHas('provider', fn ($q) => $q->where('driver', 'cloudflare')->where('active', 'y'))->exists();
                    })
                    ->action(function (): void {
                        /** @var DnsZone $zone */
                        $zone = $this->getOwnerRecord();
                        $binding = $zone->zoneBinding()->with('provider')->first();
                        if (! $binding || ! $binding->provider) {
                            return;
                        }

                        $res = app(CloudflareDnsDriver::class)->pullZoneRecords($binding->provider, $zone, $binding);
                        Notification::make()
                            ->title(RivoLang::label("Cloudflare aktualisiert ({$res['total']} Einträge)", "Cloudflare refreshed ({$res['total']} records)"))
                            ->body(RivoLang::label("Neu: {$res['imported']} · Aktualisiert: {$res['updated']} · Entfernt: {$res['removed']}", "Imported: {$res['imported']} · Updated: {$res['updated']} · Removed: {$res['removed']}"))
                            ->success()
                            ->send();
                    }),
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        /** @var DnsZone $zone */
                        $zone = $this->getOwnerRecord();
                        $data['zone'] = $zone->id;
                        $data['server_id'] = (int) ($zone->server_id ?: 1);
                        unset($data['cf_proxied']);

                        return $data;
                    })
                    ->after(function ($record, array $data): void {
                        $this->persistProxyPreference($record, (bool) ($data['cf_proxied'] ?? false));
                    }),
            ]);
    }

    private function persistProxyPreference($record, bool $proxied): void
    {
        if (! $record || ! DbSchema::hasTable('rivo_dns_zone_bindings') || ! DbSchema::hasTable('rivo_dns_record_meta')) {
            return;
        }
        /** @var DnsZone $zone */
        $zone = $this->getOwnerRecord();
        $binding = $zone->zoneBinding()->with('provider')->first();
        if (! $binding || ! $binding->provider || $binding->provider->driver !== 'cloudflare') {
            return;
        }

        DB::table('rivo_dns_record_meta')->updateOrInsert(
            ['record_id' => $record->id, 'provider_id' => $binding->provider->id],
            ['proxied' => $proxied ? 'y' : 'n']
        );

        app(CloudflareDnsDriver::class)->upsertRecord($binding->provider, $zone, $binding, $record, $proxied);
    }
}
