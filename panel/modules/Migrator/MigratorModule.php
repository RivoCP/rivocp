<?php

namespace RivoCP\Migrator;

use App\Contracts\RivoModule;
use Filament\Panel;

class MigratorModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'migrator';
    }

    public function name(): string
    {
        return 'Server Migration & Converter';
    }

    public function description(): string
    {
        return 'Modular hosting backup analyzer & migration converter for importing websites, databases, mailboxes, DNS zones, and SSL certificates with dry-run previews.';
    }

    public function version(): string
    {
        return '0.0.2';
    }

    public function serverCapabilities(): array
    {
        return ['web_server', 'db_server', 'mail_server', 'dns_server'];
    }

    public function apiPrefix(): string
    {
        return 'migrator';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public function navigationGroups(): array
    {
        return [];
    }
}
