<?php

namespace RivoCP\CrowdSec;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\CrowdSec\Filament\Pages\CrowdSecWebUiPage;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecAllowlistResource;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecDecisionResource;
use RivoCP\CrowdSec\Filament\Resources\CrowdSecNodeResource;

class CrowdSecModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'crowdsec';
    }

    public function name(): string
    {
        return 'CrowdSec Security';
    }

    public function description(): string
    {
        return 'All-in-one CrowdSec Security Web UI: live alerts, active bans, IP Inspector (CTI), Hub collections, cluster allowlists & multi-server bouncers.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['firewall_server', 'web_server', 'mail_server'];
    }

    public function apiPrefix(): string
    {
        return 'crowdsec';
    }

    public function apiRoutesPath(): ?string
    {
        return __DIR__ . '/routes/api.php';
    }

    public function registerObservers(): void
    {
        //
    }

    public function register(Panel $panel): void
    {
        $panel
            ->pages([
                CrowdSecWebUiPage::class,
            ])
            ->resources([
                CrowdSecNodeResource::class,
                CrowdSecDecisionResource::class,
                CrowdSecAllowlistResource::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
