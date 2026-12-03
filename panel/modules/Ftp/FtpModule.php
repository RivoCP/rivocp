<?php

namespace RivoCP\Ftp;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Ftp\Filament\Resources\FileTransferAccountResource;

class FtpModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'ftp';
    }

    public function name(): string
    {
        return 'FTP / File Transfer';
    }

    public function description(): string
    {
        return 'Pure-FTPd (FTPS TLS=2) & OpenSSH internal-sftp Chroot accounts on dedicated file_server or web_server nodes.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return ['file_server', 'web_server'];
    }

    public function apiPrefix(): string
    {
        return 'ftp';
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
            FileTransferAccountResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
