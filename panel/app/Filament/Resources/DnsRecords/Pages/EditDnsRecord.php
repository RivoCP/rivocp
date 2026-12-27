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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (array_key_exists('active', $data)) {
            $val = strtoupper((string) $data['active']);
            $data['active'] = ($val === 'Y' || $data['active'] === true || $data['active'] === 1);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('active', $data)) {
            $data['active'] = ($data['active'] === true || strtoupper((string) $data['active']) === 'Y' || $data['active'] === 1 || $data['active'] === '1') ? 'Y' : 'N';
        }

        return $data;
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
