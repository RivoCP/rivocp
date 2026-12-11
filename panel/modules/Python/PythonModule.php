<?php

namespace RivoCP\Python;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Python\Filament\Resources\PythonAppResource;

class PythonModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'python';
    }

    public function name(): string
    {
        return 'Python Apps';
    }

    public function description(): string
    {
        return 'Isolated Python WSGI/ASGI web apps (venv, Gunicorn/Uvicorn) with automatic NGINX or Caddy reverse proxy.';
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
        return 'python';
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
        $panel->resources([
            PythonAppResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
