<?php

namespace App\Services;

class PhpManagerService
{
    /** @var list<string> */
    public const SUPPORTED_VERSIONS = ['8.6', '8.5', '8.4', '8.3', '8.2', '8.1'];

    /**
     * Curated installable PHP extensions (APT package suffix => metadata).
     *
     * @return array<string, array{label: string, module: string, desc: string}>
     */
    public static function extensionCatalog(): array
    {
        return [
            'imagick' => ['label' => 'ImageMagick (imagick)', 'module' => 'imagick', 'desc' => 'Bildverarbeitung & Thumbnails (WordPress, Nextcloud)'],
            'redis' => ['label' => 'Redis / Valkey (redis)', 'module' => 'redis', 'desc' => 'Object-Cache & Session-Handler'],
            'apcu' => ['label' => 'APCu (apcu)', 'module' => 'apcu', 'desc' => 'Lokaler In-Memory-Cache (Nextcloud, Symfony)'],
            'intl' => ['label' => 'Intl (intl)', 'module' => 'intl', 'desc' => 'Internationalisierung, Währungen & Datumsformate'],
            'gd' => ['label' => 'GD Graphics (gd)', 'module' => 'gd', 'desc' => 'Standard-Bildverarbeitung (WebP, AVIF, PNG, JPEG)'],
            'bcmath' => ['label' => 'BCMath (bcmath)', 'module' => 'bcmath', 'desc' => 'Präzise Dezimal-Arithmetik (Shops, Laravel)'],
            'zip' => ['label' => 'ZIP (zip)', 'module' => 'zip', 'desc' => 'ZIP-Archive erstellen & entpacken'],
            'soap' => ['label' => 'SOAP (soap)', 'module' => 'soap', 'desc' => 'SOAP-Webservices & ERP-Schnittstellen'],
            'pgsql' => ['label' => 'PostgreSQL (pdo_pgsql)', 'module' => 'pdo_pgsql', 'desc' => 'PostgreSQL-Datenbanktreiber'],
            'sqlite3' => ['label' => 'SQLite 3 (sqlite3)', 'module' => 'sqlite3', 'desc' => 'SQLite-Unterstützung'],
            'mongodb' => ['label' => 'MongoDB (mongodb)', 'module' => 'mongodb', 'desc' => 'MongoDB NoSQL-Treiber'],
            'curl' => ['label' => 'cURL (curl)', 'module' => 'curl', 'desc' => 'HTTP/API-Anfragen'],
            'mbstring' => ['label' => 'Multibyte (mbstring)', 'module' => 'mbstring', 'desc' => 'UTF-8 String-Verarbeitung'],
            'xml' => ['label' => 'XML / DOM (xml)', 'module' => 'xml', 'desc' => 'XML-, RSS- & Feed-Parser'],
            'opcache' => ['label' => 'OPcache (Zend OPcache)', 'module' => 'zend opcache', 'desc' => 'Bytecode-Cache für maximale PHP-Performance'],
        ];
    }

    /**
     * Detect installed PHP-FPM / CLI versions on the local Linux host.
     *
     * @return list<string>
     */
    public static function installedVersions(): array
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return ['8.6', '8.5', '8.4'];
        }
        $found = [];
        foreach (self::SUPPORTED_VERSIONS as $ver) {
            if (is_executable("/usr/bin/php{$ver}") || is_dir("/etc/php/{$ver}")) {
                $found[] = $ver;
            }
        }

        return $found !== [] ? $found : ['8.5'];
    }

    /**
     * Return lowercase list of currently loaded PHP modules for a specific PHP version.
     *
     * @return list<string>
     */
    public static function loadedModules(string $version): array
    {
        if (! in_array($version, self::SUPPORTED_VERSIONS, true) || PHP_OS_FAMILY === 'Windows') {
            return ['curl', 'mbstring', 'xml', 'zip', 'gd', 'intl', 'zend opcache'];
        }
        $bin = "/usr/bin/php{$version}";
        if (! is_executable($bin)) {
            return [];
        }
        $out = trim((string) @shell_exec(escapeshellarg($bin) . ' -m 2>/dev/null'));
        if ($out === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $l): string => strtolower(trim($l)),
            explode("\n", $out)
        ), static fn (string $l): bool => $l !== '' && ! str_starts_with($l, '[')));
    }

    /**
     * Read current php.ini limits for a PHP version (from RivoCP override or FPM php.ini).
     *
     * @return array{memory_limit: string, upload_max_filesize: string, post_max_size: string, max_execution_time: string, max_input_vars: string, disable_functions: string}
     */
    public static function readIniSettings(string $version): array
    {
        $defaults = [
            'memory_limit' => '256M',
            'upload_max_filesize' => '64M',
            'post_max_size' => '64M',
            'max_execution_time' => '120',
            'max_input_vars' => '3000',
            'disable_functions' => 'exec,passthru,shell_exec,system,proc_open,popen',
        ];
        if (! in_array($version, self::SUPPORTED_VERSIONS, true) || PHP_OS_FAMILY === 'Windows') {
            return $defaults;
        }

        $files = [
            "/etc/php/{$version}/fpm/php.ini",
            "/etc/php/{$version}/fpm/conf.d/99-rivocp-custom.ini",
        ];
        foreach ($files as $file) {
            if (! is_readable($file)) {
                continue;
            }
            $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $t = trim($line);
                if ($t === '' || str_starts_with($t, ';') || str_starts_with($t, '#') || ! str_contains($t, '=')) {
                    continue;
                }
                [$k, $v] = array_map('trim', explode('=', $t, 2));
                if (array_key_exists($k, $defaults)) {
                    $defaults[$k] = trim($v, "\"' ");
                }
            }
        }

        return $defaults;
    }
}
