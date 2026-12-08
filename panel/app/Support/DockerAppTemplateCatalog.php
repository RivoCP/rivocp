<?php

namespace App\Support;

use RivoCP\Docker\Services\DockerTemplateCatalog;

/**
 * Backwards-compatible facade delegating to the modular RivoCP\Docker\Services\DockerTemplateCatalog.
 */
final class DockerAppTemplateCatalog
{
    /**
     * @return array<string, array{category: string, label: string, stack_name: string, port: int, memory: string, env: string, compose: string}>
     */
    public static function templates(): array
    {
        return DockerTemplateCatalog::templates();
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return DockerTemplateCatalog::options();
    }
}
