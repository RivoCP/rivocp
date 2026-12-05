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
        'valkey' => 'Valkey (Redis-compatible)',
        'redis' => 'Redis',
        'dragonfly' => 'Dragonfly (High-Perf Redis Drop-in)',
        'keydb' => 'KeyDB (Multi-Threaded Redis Drop-in)',
        'mongodb' => 'MongoDB',
    ];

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
