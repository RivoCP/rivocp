<?php

namespace RivoCP\Backups;

use App\Contracts\RivoModule;
use Filament\Panel;

class BackupsModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'backups';
    }

    public function name(): string
    {
        return 'Backup Storage Targets';
    }

    public function description(): string
    {
        return 'Centralized encrypted backup storage destinations (Local, S3, Cloudflare R2, SFTP / Storage Box) shared across Websites, Databases, and Docker stacks.';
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
        return 'backups';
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
        // Integrated directly as a tab inside System -> Panel Settings
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
