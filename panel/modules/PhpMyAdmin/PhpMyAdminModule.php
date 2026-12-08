<?php

namespace RivoCP\PhpMyAdmin;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminInstanceResource;
use RivoCP\PhpMyAdmin\Filament\Resources\PhpMyAdminSsoLogResource;

class PhpMyAdminModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'phpmyadmin';
    }

    public function name(): string
    {
        return 'phpMyAdmin';
    }

    public function description(): string
    {
        return 'Multi-server phpMyAdmin management with hardened config.inc.php, HMAC-SHA256 single-use SSO handoff, IP allowlisting, and secret rotation.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['db_server', 'web_server'];
    }

    public function apiPrefix(): string
    {
        return 'phpmyadmin';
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
        // phpMyAdmin is served directly at /phpmyadmin/ for all authenticated users when installed;
        // the empty PhpMyAdminInstanceResource management table is no longer registered in the UI.
        $panel->resources([
            PhpMyAdminSsoLogResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
