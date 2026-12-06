<?php

namespace App\Filament\Resources\DnsRecords\Pages;

use App\Filament\Resources\DnsRecords\DnsRecordResource;
use App\Models\DnsZone;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;

class EditDnsRecord extends EditRecord
{
    protected static string $resource = DnsRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $proxied = (bool) ($this->form->getRawState()['cf_proxied'] ?? false);
        if (! $this->record || ! Schema::hasTable('rivo_dns_zone_bindings') || ! Schema::hasTable('rivo_dns_record_meta')) {
            return;
        }

        $zone = DnsZone::withoutGlobalScopes()->with('zoneBinding.provider')->find((int) $this->record->zone);
        $binding = $zone?->zoneBinding;
        if (! $zone || ! $binding || ! $binding->provider || $binding->provider->driver !== 'cloudflare') {
            return;
        }

        DB::table('rivo_dns_record_meta')->updateOrInsert(
            ['record_id' => $this->record->id, 'provider_id' => $binding->provider->id],
            ['proxied' => $proxied ? 'y' : 'n']
        );

        app(CloudflareDnsDriver::class)->upsertRecord($binding->provider, $zone, $binding, $this->record, $proxied);
    }
}
