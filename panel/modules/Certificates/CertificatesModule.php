<?php

namespace RivoCP\Certificates;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Certificates\Filament\Resources\CertificateResource;

class CertificatesModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'certificates';
    }

    public function name(): string
    {
        return 'TLS Certificates (ACME)';
    }

    public function description(): string
    {
        return 'Centralized acme.sh / Let\'s Encrypt & ZeroSSL certificate management with shared Web, Mail (SNI/DANE) & FTP bindings.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['web_server', 'mail_server', 'file_server'];
    }

    public function apiPrefix(): string
    {
        return 'certificates';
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
            CertificateResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
