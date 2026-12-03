<?php

namespace RivoCP\Web;

use App\Contracts\RivoModule;
use App\Models\WebDomain;
use App\Observers\WebDomainObserver;
use Filament\Panel;
use RivoCP\Web\Filament\Resources\WebSiteProfileResource;

class WebModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'web';
    }

    public function name(): string
    {
        return 'Web Hosting';
    }

    public function description(): string
    {
        return 'Apache/NGINX virtual hosts, PHP-FPM versions, SSL/ACME, directive snippets, Shell, Cron, Protected Folders & WebDAV.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['web_server'];
    }

    public function apiPrefix(): string
    {
        return 'web';
    }

    public function apiRoutesPath(): ?string
    {
        return __DIR__ . '/routes/api.php';
    }

    public function registerObservers(): void
    {
        WebDomain::observe(WebDomainObserver::class);
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            WebSiteProfileResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
