<?php

namespace RivoCP\Mcp;

use App\Contracts\RivoModule;
use Filament\Panel;
use RivoCP\Mcp\Filament\Pages\McpServerPage;

class McpModule implements RivoModule
{
    public function getId(): string
    {
        return $this->id();
    }

    public function id(): string
    {
        return 'mcp';
    }

    public function name(): string
    {
        return 'MCP Server (AI Agents)';
    }

    public function description(): string
    {
        return 'Built-in Streamable HTTP Model Context Protocol (MCP 2025-03-26) server with scoped Bearer tokens for Antigravity, Claude, and Cursor.';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function serverCapabilities(): array
    {
        return [];
    }

    public function apiPrefix(): string
    {
        return 'mcp';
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
        $panel->pages([
            McpServerPage::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
