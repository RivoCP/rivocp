<?php

namespace App\Observers;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsZoneBinding;

class DnsRecordObserver
{
    private static bool $suppressCloudflareSync = false;

    /**
     * Execute a callback without pushing changes back to Cloudflare (used during Pull/Import).
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutCloudflareSync(Closure $callback): mixed
    {
        $previous = self::$suppressCloudflareSync;
        self::$suppressCloudflareSync = true;

        try {
            return $callback();
        } finally {
            self::$suppressCloudflareSync = $previous;
        }
    }

    public function saved(DnsRecord $record): void
    {
        $zone = $this->bumpZoneSerial((int) $record->zone);

        if (self::$suppressCloudflareSync || ! $zone) {
            return;
        }

        $binding = $this->resolveActiveCloudflareBinding($zone);
        if (! $binding || ! $binding->provider) {
            return;
        }

        try {
            app(CloudflareDnsDriver::class)->upsertRecord($binding->provider, $zone, $binding, $record);
        } catch (\Throwable $e) {
            Log::warning('Cloudflare DNS upsert failed: ' . $e->getMessage(), [
                'zone_id' => $zone->id,
                'record_id' => $record->id,
            ]);
        }
    }

    public function deleted(DnsRecord $record): void
    {
        $zone = $this->bumpZoneSerial((int) $record->zone);

        if (self::$suppressCloudflareSync || ! $zone) {
            return;
        }

        $binding = $this->resolveActiveCloudflareBinding($zone);
        if (! $binding || ! $binding->provider) {
            return;
        }

        try {
            app(CloudflareDnsDriver::class)->deleteRecord($binding->provider, $binding, $record);
        } catch (\Throwable $e) {
            Log::warning('Cloudflare DNS delete failed: ' . $e->getMessage(), [
                'zone_id' => $zone->id,
                'record_id' => $record->id,
            ]);
        }
    }

    private function bumpZoneSerial(int $zoneId): ?DnsZone
    {
        if ($zoneId <= 0) {
            return null;
        }

        $zone = DnsZone::withoutGlobalScopes()->where('id', $zoneId)->first();
        if (! $zone) {
            return null;
        }

        $zone->serial = DnsZoneObserver::nextSerial((int) $zone->serial);
        if (\App\Support\DnsModeResolver::isCloudflareActive()) {
            DnsZone::withoutEvents(fn () => $zone->save());
        } else {
            $zone->save();
        }

        return $zone;
    }

    private function resolveActiveCloudflareBinding(DnsZone $zone): ?DnsZoneBinding
    {
        if (! Schema::hasTable('rivo_dns_zone_bindings') || ! Schema::hasTable('rivo_dns_providers')) {
            return null;
        }

        $binding = DnsZoneBinding::withoutGlobalScopes()
            ->with('provider')
            ->where('zone_id', $zone->id)
            ->first();

        if (! $binding || ! $binding->provider) {
            return null;
        }

        if ($binding->provider->driver !== 'cloudflare' || $binding->provider->active !== 'y') {
            return null;
        }

        if (! in_array((string) $binding->sync_mode, ['push', 'bidirectional'], true)) {
            return null;
        }

        return $binding;
    }
}
