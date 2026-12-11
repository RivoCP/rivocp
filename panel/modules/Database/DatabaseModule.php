<?php

namespace RivoCP\Database;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Database\Filament\Pages\ManageDatabaseEngines;
use RivoCP\Database\Filament\Resources\DatabaseInstanceResource;

class DatabaseModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'database';
    }

    public function name(): string
    {
        return 'Databases';
    }

    public function description(): string
    {
        return 'MariaDB, MySQL, PostgreSQL, Valkey/Redis & MongoDB instances running side-by-side or on dedicated db_server nodes.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['db_server'];
    }

    public function apiPrefix(): string
    {
        return 'database';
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
            DatabaseInstanceResource::class,
        ]);
        $panel->pages([
            ManageDatabaseEngines::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
