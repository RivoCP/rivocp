<?php

namespace RivoCP\Docker;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Docker\Filament\Resources\DockerStackResource;

class DockerModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'docker';
    }

    public function name(): string
    {
        return 'Docker & Compose';
    }

    public function description(): string
    {
        return 'Modular Docker & Compose stack orchestration with 1-click app templates, live container telemetry & logs, deployment history with 1-click rollback, container cron jobs, volume/S3 backups, and Git webhooks.';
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
        return 'docker';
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
        $panel->resources([
            DockerStackResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
