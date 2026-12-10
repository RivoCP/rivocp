<?php

namespace RivoCP\Templates;

use App\Contracts\RivoModule;
use Filament\Panel;

class TemplatesModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'templates';
    }

    public function name(): string
    {
        return 'Service Templates';
    }

    public function description(): string
    {
        return 'Update-safe conf-custom service template editor with variable catalog, syntax & security validator, live preview, diff vs. master, and 1-click reset.';
    }

    public function version(): string
    {
        return '0.0.2';
    }

    public function serverCapabilities(): array
    {
        return ['web_server', 'mail_server', 'dns_server'];
    }

    public function apiPrefix(): string
    {
        return 'templates';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public function navigationGroups(): array
    {
        return [];
    }
}
