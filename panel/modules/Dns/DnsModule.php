<?php

namespace RivoCP\Dns;

use App\Contracts\RivoModule;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Observers\DnsRecordObserver;
use App\Observers\DnsZoneObserver;
use Filament\Panel;
use RivoCP\Dns\Filament\Resources\DnsProviderResource;
use RivoCP\Dns\Filament\Resources\DnsZoneBindingResource;

class DnsModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'dns';
    }

    public function name(): string
    {
        return 'DNS Server';
    }

    public function description(): string
    {
        return 'Authoritative primary DNS zones, resource records (A/AAAA/CNAME/MX/TXT/SRV/CAA) & secondary slave zones.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['dns_server'];
    }

    public function apiPrefix(): string
    {
        return 'dns';
    }

    public function apiRoutesPath(): ?string
    {
        return __DIR__ . '/routes/api.php';
    }

    public function registerObservers(): void
    {
        DnsZone::observe(DnsZoneObserver::class);
        DnsRecord::observe(DnsRecordObserver::class);
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            DnsProviderResource::class,
            DnsZoneBindingResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
