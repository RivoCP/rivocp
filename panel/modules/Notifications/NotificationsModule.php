<?php

namespace RivoCP\Notifications;

use App\Contracts\RivoModule;
use Filament\Panel;

class NotificationsModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'notifications';
    }

    public function name(): string
    {
        return 'Alerts & Notifications';
    }

    public function description(): string
    {
        return 'Centralized alerting via Email, Telegram, Discord, Gotify, and custom HTTPS webhooks for SSL expiry, disk/RAM thresholds, failed backups, and security audits.';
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
        return 'notifications';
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
