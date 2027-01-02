<?php

namespace RivoCP\Database\Services;

use RivoCP\Database\Models\DatabaseInstance;

/**
 * Unified multi-engine database provisioner & connection builder for
 * MariaDB/MySQL, PostgreSQL, Valkey/Redis, and MongoDB.
 */
class DatabaseEngineProvisioner
{
    public const SUPPORTED_ENGINES = [
        'mariadb' => 'MariaDB',
        'mysql' => 'MySQL',
        'postgresql' => 'PostgreSQL',
        'valkey' => 'Valkey (Redis-kompatibel)',
        'redis' => 'Redis',
        'dragonfly' => 'Dragonfly',
        'keydb' => 'KeyDB',
        'mongodb' => 'MongoDB',
    ];

    /**
     * Officially supported MariaDB releases (LTS & Standard/Rolling).
     *
     * @return array{lts: array<string, string>, rolling: array<string, string>}
     */
    public static function mariaDbVersions(): array
    {
        return [
            'lts' => [
                '12.3' => 'MariaDB 12.3 LTS (Flagship · EOL 06/2029)',
                '11.8' => 'MariaDB 11.8 LTS (EOL 06/2028)',
                '11.4' => 'MariaDB 11.4 LTS (EOL 05/2029)',
                '10.11' => 'MariaDB 10.11 LTS (EOL 02/2028)',
            ],
            'rolling' => [
                '13.0' => 'MariaDB 13.0 (Standard / Rolling)',
                '12.2' => 'MariaDB 12.2 (Standard / Rolling)',
                '12.1' => 'MariaDB 12.1 (Standard / Rolling)',
                '12.0' => 'MariaDB 12.0 (Standard / Rolling)',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedMariaDbVersionKeys(): array
    {
        $versions = self::mariaDbVersions();

        return array_values(array_merge(
            array_keys($versions['lts']),
            array_keys($versions['rolling']),
        ));
    }

    /**
     * Curated selectable versions for all supported database engines.
     *
     * @return array<string, array<string, string>>
     */
    public static function engineVersions(): array
    {
        return [
            'mariadb' => [
                '12.3' => 'MariaDB 12.3 LTS (EOL 06/2029)',
                '11.8' => 'MariaDB 11.8 LTS (EOL 06/2028)',
                '11.4' => 'MariaDB 11.4 LTS (EOL 05/2029)',
                '10.11' => 'MariaDB 10.11 LTS (EOL 02/2028)',
                '13.0' => 'MariaDB 13.0 (Standard / Rolling)',
                '12.2' => 'MariaDB 12.2 (Standard / Rolling)',
            ],
            'postgresql' => [
                '18' => 'PostgreSQL 18 (Aktuell)',
                '17' => 'PostgreSQL 17',
                '16' => 'PostgreSQL 16 LTS',
                '15' => 'PostgreSQL 15',
                'distro' => 'PostgreSQL (Distro-Standard)',
            ],
            'redis' => [
                '8.0' => 'Redis 8.0 (Aktuell)',
                '7.4' => 'Redis 7.4',
                'distro' => 'Redis (Distro-Standard)',
            ],
            'valkey' => [
                '8.1' => 'Valkey 8.1 (Aktuell)',
                '8.0' => 'Valkey 8.0 LTS',
                'distro' => 'Valkey (Distro-Standard)',
            ],
            'mongodb' => [
                '8.0' => 'MongoDB 8.0 (Aktuell)',
                '7.0' => 'MongoDB 7.0 LTS',
            ],
            'dragonfly' => [
                'latest' => 'Dragonfly Latest (Offizielles Repo)',
            ],
            'keydb' => [
                'distro' => 'KeyDB (APT-Standard)',
            ],
        ];
    }

    /**
     * Short human-readable engine tagline (replaces raw port numbers in the UI).
     */
    public static function engineSubtitle(string $engine): string
    {
        return match ($engine) {
            'mariadb' => 'Relationale SQL-Datenbank (MySQL-kompatibel)',
            'mysql' => 'Relationale SQL-Datenbank',
            'postgresql' => 'Objektrelationale SQL-Datenbank (ACID & JSONB)',
            'valkey' => 'Open-Source In-Memory Key-Value Store',
            'redis' => 'In-Memory Cache & Message Broker',
            'dragonfly' => 'Multi-Threaded In-Memory Data Store',
            'keydb' => 'Multi-Threaded Redis-Fork',
            'mongodb' => 'Dokumentenorientierte NoSQL-Datenbank',
            default => 'Datenbank-Engine',
        };
    }

    /**
     * Default target version key for a given engine.
     */
    public static function defaultVersionFor(string $engine): string
    {
        return match ($engine) {
            'mariadb' => '11.8',
            'postgresql' => '17',
            'redis' => '8.0',
            'valkey' => '8.1',
            'mongodb' => '8.0',
            'dragonfly' => 'latest',
            default => 'distro',
        };
    }

    /**
     * Build the official Debian/Ubuntu MariaDB repository & upgrade command for a target version.
     */
    public static function mariaDbSwitchCommand(string $version): string
    {
        if (! in_array($version, self::allowedMariaDbVersionKeys(), true)) {
            $version = '11.8';
        }

        return sprintf(
            'curl -LsS https://r.mariadb.com/downloads/mariadb_repo_setup | bash -s -- --mariadb-server-version="mariadb-%s" && apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server mariadb-client && systemctl restart mariadb && mariadb-upgrade --force',
            $version
        );
    }

    /**
     * Detect the currently installed local MariaDB/MySQL version string (best-effort).
     */
    public static function detectInstalledMariaDbVersion(): ?string
    {
        $ver = self::detectInstalledVersion('mariadb');

        return $ver !== null ? 'MariaDB ' . $ver : null;
    }

    /**
     * Detect the installed version string for any supported database engine (best-effort, zero error on missing binaries).
     */
    public static function detectInstalledVersion(string $engine): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        $specs = [
            'mariadb' => [
                'bins' => ['/usr/bin/mariadb', '/usr/sbin/mariadbd', '/usr/bin/mysql'],
                'regex' => '/(\d+\.\d+\.\d+)-MariaDB/i',
            ],
            'mysql' => [
                'bins' => ['/usr/sbin/mysqld', '/usr/bin/mysql'],
                'regex' => '/Ver\s+(\d+\.\d+\.\d+)/i',
            ],
            'postgresql' => [
                'bins' => array_merge(glob('/usr/lib/postgresql/*/bin/postgres') ?: [], ['/usr/bin/postgres']),
                'regex' => '/PostgreSQL\)\s+(\d+\.\d+(?:\.\d+)?)/i',
            ],
            'redis' => [
                'bins' => ['/usr/bin/redis-server', '/usr/sbin/redis-server'],
                'regex' => '/v=(\d+\.\d+\.\d+)/i',
            ],
            'valkey' => [
                'bins' => ['/usr/bin/valkey-server', '/usr/sbin/valkey-server'],
                'regex' => '/v=(\d+\.\d+\.\d+)/i',
            ],
            'dragonfly' => [
                'bins' => ['/usr/bin/dragonfly', '/usr/local/bin/dragonfly'],
                'regex' => '/v?(\d+\.\d+\.\d+)/i',
            ],
            'keydb' => [
                'bins' => ['/usr/bin/keydb-server', '/usr/sbin/keydb-server'],
                'regex' => '/v=(\d+\.\d+\.\d+)/i',
            ],
            'mongodb' => [
                'bins' => ['/usr/bin/mongod', '/usr/sbin/mongod'],
                'regex' => '/db version v(\d+\.\d+\.\d+)/i',
            ],
        ];

        $spec = $specs[$engine] ?? null;
        if ($spec === null) {
            return null;
        }

        foreach ($spec['bins'] as $bin) {
            if (is_string($bin) && is_executable($bin)) {
                $out = \rivo_shell_exec(escapeshellarg($bin) . ' --version 2>/dev/null');
                if (is_string($out) && preg_match($spec['regex'], $out, $m)) {
                    return $m[1];
                }
            }
        }

        return null;
    }

    /**
     * Detect which database engines are installed on the local Linux host.
     *
     * @return list<string>
     */
    public static function detectInstalledEngines(?string $rootPrefix = null): array
    {
        $prefix = $rootPrefix !== null ? rtrim($rootPrefix, '/\\') : '';
        $checks = [
            'mariadb' => ['/usr/sbin/mariadbd', '/usr/bin/mariadbd', '/usr/bin/mariadb'],
            'mysql' => ['/usr/sbin/mysqld'],
            'postgresql' => ['/usr/bin/postgres', '/usr/lib/postgresql'],
            'valkey' => ['/usr/bin/valkey-server', '/usr/sbin/valkey-server'],
            'redis' => ['/usr/bin/redis-server', '/usr/sbin/redis-server'],
            'dragonfly' => ['/usr/bin/dragonfly', '/usr/local/bin/dragonfly'],
            'keydb' => ['/usr/bin/keydb-server', '/usr/sbin/keydb-server'],
            'mongodb' => ['/usr/bin/mongod', '/usr/sbin/mongod'],
        ];

        $installed = [];
        foreach ($checks as $engine => $paths) {
            foreach ($paths as $path) {
                $full = $prefix . $path;
                if ($engine === 'postgresql' && str_ends_with($path, '/postgresql')) {
                    if (is_dir($full) && count(glob($full . '/*/bin/postgres') ?: []) > 0) {
                        $installed[] = $engine;
                        break;
                    }
                } elseif (is_file($full) || is_link($full)) {
                    // Avoid reporting MySQL when /usr/sbin/mysqld is just a MariaDB symlink
                    if ($engine === 'mysql' && in_array('mariadb', $installed, true) && is_link($full)) {
                        $target = (string) @readlink($full);
                        if (str_contains(strtolower($target), 'mariadb')) {
                            continue;
                        }
                    }
                    $installed[] = $engine;
                    break;
                }
            }
        }

        return $installed;
    }

    /**
     * Return dropdown options containing ONLY installed engines (plus an optional currently-selected engine on edit).
     *
     * @return array<string, string>
     */
    public static function installedEngineOptions(?string $alwaysInclude = null, ?string $rootPrefix = null): array
    {
        $installed = self::detectInstalledEngines($rootPrefix);

        if ($alwaysInclude !== null && isset(self::SUPPORTED_ENGINES[$alwaysInclude]) && ! in_array($alwaysInclude, $installed, true)) {
            $installed[] = $alwaysInclude;
        }

        // On non-Linux dev/test hosts where no Linux binaries exist, keep MariaDB as safe default
        if ($installed === []) {
            $installed = ['mariadb'];
        }

        $options = [];
        foreach (self::SUPPORTED_ENGINES as $key => $label) {
            if (in_array($key, $installed, true)) {
                $options[$key] = $label;
            }
        }

        return $options;
    }

    /**
     * Return engines that are supported by RivoCP but NOT yet installed locally.
     *
     * @return array<string, string>
     */
    public static function missingEngineOptions(?string $rootPrefix = null): array
    {
        $installed = self::detectInstalledEngines($rootPrefix);
        $missing = [];

        foreach (self::SUPPORTED_ENGINES as $key => $label) {
            if (! in_array($key, $installed, true)) {
                $missing[$key] = $label;
            }
        }

        return $missing;
    }

    public static function defaultPort(string $engine): int
    {
        return match ($engine) {
            'postgresql' => 5432,
            'valkey', 'redis', 'dragonfly', 'keydb' => 6379,
            'mongodb' => 27017,
            default => 3306,
        };
    }

    /**
     * Official Debian/Ubuntu APT installation command for each supported database engine.
     */
    public static function installCommand(string $engine): string
    {
        return match ($engine) {
            'dragonfly' => 'curl -fsSLo /usr/share/keyrings/dragonfly-keyring.public https://packages.dragonflydb.io/pgp-key.public && curl -fsSLo /etc/apt/sources.list.d/dragonfly.sources https://packages.dragonflydb.io/dragonfly.sources && apt-get update && apt-get install -y dragonfly && systemctl enable --now dragonfly',
            'valkey' => 'apt-get update && apt-get install -y valkey && systemctl enable --now valkey-server',
            'redis' => 'apt-get update && apt-get install -y redis-server && systemctl enable --now redis-server',
            'keydb' => 'apt-get update && apt-get install -y keydb-server && systemctl enable --now keydb-server',
            'postgresql' => 'apt-get update && apt-get install -y postgresql postgresql-contrib && systemctl enable --now postgresql',
            'mongodb' => 'apt-get update && apt-get install -y mongodb-org && systemctl enable --now mongod',
            default => 'apt-get update && apt-get install -y mariadb-server && systemctl enable --now mariadb',
        };
    }

    /**
     * Build connection details & engine-specific provisioning commands (without exposing plaintext passwords).
     *
     * @return array{
     *   engine: string,
     *   host: string,
     *   port: int,
     *   tls: bool,
     *   connection_uri: string,
     *   provision_statements: array<int, string>,
     *   backup_command: ?string
     * }
     */
    public function describe(DatabaseInstance $instance): array
    {
        $host = $instance->server?->server_name ?: '127.0.0.1';
        $port = (int) ($instance->port ?: self::defaultPort((string) $instance->engine));
        $tls = $instance->require_tls === 'y';
        $name = (string) $instance->name;
        $user = (string) $instance->username;

        return match ($instance->engine) {
            'postgresql' => [
                'engine' => 'postgresql',
                'host' => $host,
                'port' => $port,
                'tls' => $tls,
                'connection_uri' => "postgresql://{$user}:<PASSWORD>@{$host}:{$port}/{$name}" . ($tls ? '?sslmode=require' : ''),
                'provision_statements' => $this->postgresStatements($instance),
                'backup_command' => 'pg_dump --format=custom --no-owner ' . escapeshellarg($name),
            ],
            'valkey', 'redis', 'dragonfly', 'keydb' => [
                'engine' => (string) $instance->engine,
                'host' => $host,
                'port' => $port,
                'tls' => $tls,
                'connection_uri' => ($tls ? 'rediss' : 'redis') . "://{$user}:<PASSWORD>@{$host}:{$port}/0",
                'provision_statements' => [
                    "ACL SETUSER {$user} on >\<PASSWORD\> ~{$name}:* &{$name}:* +@all -@dangerous",
                    "CONFIG SET maxmemory " . max(16, (int) ($instance->memory_limit_mb ?: 256)) . "mb",
                    "CONFIG SET maxmemory-policy " . ($instance->eviction_policy ?: 'allkeys-lru'),
                ],
                'backup_command' => match ($instance->engine) {
                    'valkey' => 'valkey-cli BGSAVE',
                    'keydb' => 'keydb-cli BGSAVE',
                    default => 'redis-cli BGSAVE',
                },
            ],
            'mongodb' => [
                'engine' => 'mongodb',
                'host' => $host,
                'port' => $port,
                'tls' => $tls,
                'connection_uri' => "mongodb://{$user}:<PASSWORD>@{$host}:{$port}/{$name}" . ($tls ? '?tls=true' : ''),
                'provision_statements' => [
                    "use {$name};",
                    "db.createUser({ user: \"{$user}\", pwd: \"<PASSWORD>\", roles: [{ role: \"" . ($instance->mongo_role ?: 'readWrite') . "\", db: \"{$name}\" }] });",
                ],
                'backup_command' => 'mongodump --db=' . escapeshellarg($name) . ' --gzip --archive',
            ],
            default => [
                'engine' => (string) $instance->engine,
                'host' => $host,
                'port' => $port,
                'tls' => $tls,
                'connection_uri' => "mysql://{$user}:<PASSWORD>@{$host}:{$port}/{$name}" . ($tls ? '?ssl-mode=REQUIRED' : ''),
                'provision_statements' => [
                    "CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;",
                    "CREATE USER IF NOT EXISTS '{$user}'@'%' IDENTIFIED BY '<PASSWORD>'" . ($tls ? ' REQUIRE SSL' : '') . ';',
                    "GRANT ALL PRIVILEGES ON `{$name}`.* TO '{$user}'@'%';",
                ],
                'backup_command' => 'mariadb-dump --single-transaction --routines --triggers ' . escapeshellarg($name),
            ],
        };
    }

    /**
     * @return array<int, string>
     */
    private function postgresStatements(DatabaseInstance $instance): array
    {
        $stmts = [
            "CREATE ROLE \"{$instance->username}\" LOGIN PASSWORD '<PASSWORD>';",
            "CREATE DATABASE \"{$instance->name}\" OWNER \"{$instance->username}\" ENCODING 'UTF8';",
        ];

        if (! empty($instance->pg_extensions)) {
            $exts = array_filter(array_map('trim', explode(',', (string) $instance->pg_extensions)));
            foreach ($exts as $ext) {
                if (preg_match('/^[a-zA-Z0-9_-]+$/', $ext)) {
                    $stmts[] = "CREATE EXTENSION IF NOT EXISTS \"{$ext}\";";
                }
            }
        }

        return $stmts;
    }
}
