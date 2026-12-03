<?php

namespace RivoCP\Database;

use App\Contracts\RivoModule;
use Filament\Panel;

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
        return 'MariaDB, MySQL & PostgreSQL databases and database users on dedicated or shared db_server nodes.';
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
        //
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
