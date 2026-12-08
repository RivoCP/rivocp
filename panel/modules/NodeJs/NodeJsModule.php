<?php

namespace RivoCP\NodeJs;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\NodeJs\Filament\Resources\NodeAppResource;

class NodeJsModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'nodejs';
    }

    public function name(): string
    {
        return 'Node.js Apps';
    }

    public function description(): string
    {
        return 'Managed Node.js 20/22/24 applications via fnm + systemd with reverse proxy, TLS, encrypted .env, and GitHub Auto-Deploy.';
    }

    public function version(): string
    {
        return '2.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['web_server'];
    }

    public function apiPrefix(): string
    {
        return 'nodejs';
    }

    public function apiRoutesPath(): ?string
    {
        return null;
    }

    public function registerObservers(): void
    {
        //
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            NodeAppResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
