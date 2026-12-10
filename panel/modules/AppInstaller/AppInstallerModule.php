<?php

namespace RivoCP\AppInstaller;

use App\Contracts\RivoModule;
use Filament\Panel;

class AppInstallerModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'app-installer';
    }

    public function name(): string
    {
        return '1-Click App Installer';
    }

    public function description(): string
    {
        return 'One-click web application installer for WordPress, Nextcloud, Laravel, Matomo, BookStack, Joomla, Drupal, and MediaWiki with automatic database creation and optimized VHost profiles.';
    }

    public function version(): string
    {
        return '0.0.2';
    }

    public function serverCapabilities(): array
    {
        return ['web_server', 'db_server'];
    }

    public function apiPrefix(): string
    {
        return 'apps';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public function navigationGroups(): array
    {
        return [];
    }
}
