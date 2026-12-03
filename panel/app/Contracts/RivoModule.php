<?php

namespace App\Contracts;

use Filament\Contracts\Plugin;

/**
 * Contract for all RivoCP service modules (Web, FTP, Database, Mail, DNS,
 * and future modules like Containers, Backup, Git Deploy, Billing, etc.).
 *
 * Every module is a self-contained Filament Plugin + OpenAPI v1 route provider
 * that declares which multi-server cluster role(s) can execute its workloads.
 */
interface RivoModule extends Plugin
{
    /**
     * Unique lowercase module identifier (e.g. "web", "ftp", "database", "mail", "dns").
     */
    public function id(): string;

    /**
     * Human-readable module display name.
     */
    public function name(): string;

    /**
     * Short description of the service this module provides.
     */
    public function description(): string;

    /**
     * Module semantic version.
     */
    public function version(): string;

    /**
     * ISPConfig `server` table capability column(s) that can host this service
     * (e.g. ['web_server'], ['file_server', 'web_server'], ['db_server'], ['mail_server'], ['dns_server']).
     *
     * @return array<int, string>
     */
    public function serverCapabilities(): array;

    /**
     * Route prefix under `/api/v1/` (e.g. "web", "ftp", "database", "mail", "dns").
     */
    public function apiPrefix(): string;

    /**
     * Optional path to this module's OpenAPI REST routes file.
     */
    public function apiRoutesPath(): ?string;

    /**
     * Register Eloquent model observers owned by this module.
     */
    public function registerObservers(): void;
}
