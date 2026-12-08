<?php

namespace RivoCP\GitHub;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\GitHub\Filament\Pages\GitHubIntegrationPage;

class GitHubModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'github';
    }

    public function name(): string
    {
        return 'GitHub Integration';
    }

    public function description(): string
    {
        return 'Complete GitHub integration: encrypted PAT/App connections, repository & branch browser, 1-click GitHub webhook & SSH deploy key provisioning, auto-deploy for Docker stacks & websites, and webhook delivery audit log.';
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
        return 'github';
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
        $panel->pages([
            GitHubIntegrationPage::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
