<?php

namespace RivoCP\FileManager;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\FileManager\Filament\Pages\WebFtpPage;
use RivoCP\FileManager\Filament\Resources\FileManagerInstanceResource;
use RivoCP\FileManager\Filament\Resources\FileManagerSsoLogResource;

class FileManagerModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'filemanager';
    }

    public function name(): string
    {
        return 'File Manager (FileGator v8)';
    }

    public function description(): string
    {
        return 'Multi-user web file manager powered by FileGator v8 with per-website chroot isolation, HMAC-SHA256 single-use SSO, archive tools & upload hardening.';
    }

    public function version(): string
    {
        return '8.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['web_server', 'file_server'];
    }

    public function apiPrefix(): string
    {
        return 'filemanager';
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
            FileManagerInstanceResource::class,
            FileManagerSsoLogResource::class,
        ]);

        $panel->pages([
            WebFtpPage::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
