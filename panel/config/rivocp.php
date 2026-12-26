<?php

use RivoCP\Backups\BackupsModule;
use RivoCP\Certificates\CertificatesModule;
use RivoCP\CrowdSec\CrowdSecModule;
use RivoCP\Database\DatabaseModule;
use RivoCP\Dns\DnsModule;
use RivoCP\Docker\DockerModule;
use RivoCP\FileManager\FileManagerModule;
use RivoCP\Ftp\FtpModule;
use RivoCP\GitHub\GitHubModule;
use RivoCP\Mail\MailModule;
use RivoCP\Mcp\McpModule;
use RivoCP\NodeJs\NodeJsModule;
use RivoCP\Notifications\NotificationsModule;
use RivoCP\PhpMyAdmin\PhpMyAdminModule;
use RivoCP\Python\PythonModule;
use RivoCP\Web\WebModule;

return [
    /*
    |--------------------------------------------------------------------------
    | Registered RivoCP Service Modules
    |--------------------------------------------------------------------------
    | Each module is a self-contained Filament Plugin + OpenAPI v1 provider
    | that can target its own dedicated server role(s) in a multi-server cluster.
    | Drop any new module into panel/modules/<Name>/ and add its class here.
    */
    'modules' => [
        WebModule::class,
        FtpModule::class,
        DatabaseModule::class,
        MailModule::class,
        DnsModule::class,
        CertificatesModule::class,
        CrowdSecModule::class,
        PhpMyAdminModule::class,
        FileManagerModule::class,
        DockerModule::class,
        GitHubModule::class,
        NodeJsModule::class,
        PythonModule::class,
        NotificationsModule::class,
        BackupsModule::class,
        McpModule::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Disabled Modules
    |--------------------------------------------------------------------------
    | Comma-separated module IDs via RIVOCP_DISABLED_MODULES (e.g. "ftp,dns").
    */
    'disabled_modules' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('RIVOCP_DISABLED_MODULES', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | RivoCP Extension & Theme Store Registry Feed
    |--------------------------------------------------------------------------
    | HTTPS-only JSON registry URL (default: official RivoCP/registry catalog).
    */
    'registry_url' => env('RIVOCP_REGISTRY_URL', 'https://raw.githubusercontent.com/RivoCP/registry/main/registry.json'),
    'registry_cache_ttl' => (int) env('RIVOCP_REGISTRY_CACHE_TTL', 900),
];
