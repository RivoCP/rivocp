<?php

namespace RivoCP\Database\Services;

final class DatabaseAdminAppCatalog
{
    /**
     * Catalog of open-source database management web UIs supported by RivoCP.
     *
     * @return array<string, array{
     *   id: string,
     *   name: string,
     *   license: string,
     *   engines: list<string>,
     *   summary_de: string,
     *   summary_en: string,
     *   url: string,
     *   detect_paths: list<string>
     * }>
     */
    public static function catalog(): array
    {
        return [
            'adminer' => [
                'id' => 'adminer',
                'name' => 'Adminer',
                'license' => 'Apache-2.0 / GPL-2.0',
                'engines' => ['mariadb', 'mysql', 'postgresql', 'mongodb'],
                'summary_de' => 'Extrem schlanke Single-File-PHP-Oberfläche für MariaDB, MySQL, PostgreSQL & MongoDB.',
                'summary_en' => 'Ultra-lightweight single-file PHP web UI for MariaDB, MySQL, PostgreSQL & MongoDB.',
                'url' => '/adminer/',
                'detect_paths' => [
                    '/usr/local/rivocp/apps/adminer/index.php',
                    '/usr/share/adminer/adminer.php',
                ],
            ],
            'redis-commander' => [
                'id' => 'redis-commander',
                'name' => 'Redis Commander',
                'license' => 'MIT',
                'engines' => ['redis', 'valkey', 'dragonfly', 'keydb'],
                'summary_de' => 'Web-Browser für Redis, Valkey, Dragonfly & KeyDB (DB0–DB15, Keys, TTL, Sets, Lists live bearbeiten).',
                'summary_en' => 'Web UI for Redis, Valkey, Dragonfly & KeyDB (DB0–DB15 key browser, TTL, sets, lists & live edit).',
                'url' => '/redis-commander/',
                'detect_paths' => [
                    '/etc/systemd/system/rivocp-redis-commander.service',
                    '/usr/local/bin/redis-commander',
                    '/usr/bin/redis-commander',
                ],
            ],
            'mongo-express' => [
                'id' => 'mongo-express',
                'name' => 'Mongo Express',
                'license' => 'MIT',
                'engines' => ['mongodb'],
                'summary_de' => 'Leichtgewichtige Web-GUI für MongoDB (Datenbanken, Collections, JSON-Dokumente & Indizes).',
                'summary_en' => 'Lightweight web admin UI for MongoDB (databases, collections, JSON documents & indexes).',
                'url' => '/mongo-express/',
                'detect_paths' => [
                    '/etc/systemd/system/rivocp-mongo-express.service',
                    '/usr/local/bin/mongo-express',
                    '/usr/bin/mongo-express',
                ],
            ],
            'pgadmin4' => [
                'id' => 'pgadmin4',
                'name' => 'pgAdmin 4',
                'license' => 'PostgreSQL',
                'engines' => ['postgresql'],
                'summary_de' => 'Vollständige Web-Administration für PostgreSQL (Query-Tool, Extensions, Rollen & Backups).',
                'summary_en' => 'Full-featured web administration platform for PostgreSQL (query tool, extensions, roles & backups).',
                'url' => '/pgadmin4/',
                'detect_paths' => [
                    '/usr/pgadmin4/web/pgAdmin4.py',
                    '/usr/pgadmin4/bin/setup-web.sh',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::catalog());
    }

    public static function isInstalled(string $appId, ?string $rootPrefix = null): bool
    {
        $catalog = self::catalog();
        if (! isset($catalog[$appId])) {
            return false;
        }

        $prefix = $rootPrefix !== null ? rtrim($rootPrefix, '/\\') : '';
        foreach ($catalog[$appId]['detect_paths'] as $path) {
            if (is_file($prefix . $path) || is_link($prefix . $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listAll(?string $rootPrefix = null): array
    {
        $items = [];
        foreach (self::catalog() as $id => $meta) {
            $items[] = [
                'id' => $id,
                'name' => $meta['name'],
                'license' => $meta['license'],
                'engines' => $meta['engines'],
                'summary_de' => $meta['summary_de'],
                'summary_en' => $meta['summary_en'],
                'url' => $meta['url'],
                'installed' => self::isInstalled($id, $rootPrefix),
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function installedApps(?string $rootPrefix = null): array
    {
        return array_values(array_filter(
            self::listAll($rootPrefix),
            fn (array $app): bool => (bool) $app['installed']
        ));
    }
}
