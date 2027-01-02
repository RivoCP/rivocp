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
     * Dynamically discover ALL installable APT extensions for a specific PHP version
     * (only extensions that actually exist in the configured APT repositories for that version),
     * including live module/package version strings.
     *
     * @return array<string, array{label: string, module: string, desc: string, installed: bool, version: ?string}>
     */
    public static function availableExtensions(string $version): array
    {
        $curated = self::extensionCatalog();
        $loaded = self::loadedModules($version);
        $loadedVersions = self::loadedModuleVersions($version);
        $excluded = [
            'fpm', 'cli', 'cgi', 'common', 'dev', 'phpdbg', 'embed', 'dbg', 'all-dev',
            'opcache-dbgsym', 'cli-dbgsym', 'fpm-dbgsym', 'cgi-dbgsym',
        ];

        $result = [];

        if (PHP_OS_FAMILY !== 'Windows' && in_array($version, self::SUPPORTED_VERSIONS, true) && is_executable('/usr/bin/apt-cache')) {
            $cacheKey = "rivo:php-apt-exts-v2:{$version}";
            $aptExts = \Illuminate\Support\Facades\Cache::remember($cacheKey, 600, static function () use ($version, $excluded): array {
                $prefix = "php{$version}-";
                $cmd = '/usr/bin/apt-cache search --names-only ' . escapeshellarg('^' . preg_quote($prefix, '/')) . ' 2>/dev/null';
                $raw = trim((string) \rivo_shell_exec($cmd));
                if ($raw === '') {
                    return [];
                }
                $found = [];
                $pkgs = [];
                foreach (explode("\n", $raw) as $line) {
                    if (! str_contains($line, ' - ')) {
                        continue;
                    }
                    [$pkg, $desc] = explode(' - ', $line, 2);
                    $pkg = trim($pkg);
                    if (! str_starts_with($pkg, $prefix)) {
                        continue;
                    }
                    $ext = substr($pkg, strlen($prefix));
                    if (
                        $ext === ''
                        || in_array($ext, $excluded, true)
                        || str_ends_with($ext, '-dbgsym')
                        || str_ends_with($ext, '-dev')
                        || ! preg_match('/^[a-z0-9][a-z0-9-]{0,31}$/', $ext)
                    ) {
                        continue;
                    }
                    $found[$ext] = ['desc' => trim($desc), 'version' => null];
                    $pkgs[] = $pkg;
                }

                // Batch-fetch candidate versions via apt-cache policy (1 fast call for all packages)
                if ($pkgs !== []) {
                    $argList = implode(' ', array_map('escapeshellarg', $pkgs));
                    $polRaw = (string) \rivo_shell_exec("/usr/bin/apt-cache policy {$argList} 2>/dev/null");
                    $curExt = null;
                    foreach (explode("\n", $polRaw) as $pl) {
                        if (preg_match('/^' . preg_quote($prefix, '/') . '([a-z0-9-]+):$/', trim($pl), $m)) {
                            $curExt = $m[1];
                        } elseif ($curExt !== null && isset($found[$curExt]) && preg_match('/^\s*Candidate:\s*([^\s+~-]+)/', $pl, $m)) {
                            $ver = trim($m[1]);
                            if (str_contains($ver, ':')) {
                                $ver = substr($ver, strpos($ver, ':') + 1);
                            }
                            if ($ver !== '' && $ver !== '(none)') {
                                $found[$curExt]['version'] = $ver;
                            }
                        }
                    }
                }

                ksort($found);

                return $found;
            });

            foreach ($aptExts as $ext => $aptMeta) {
                $meta = $curated[$ext] ?? null;
                $moduleName = $meta['module'] ?? match ($ext) {
                    'pgsql' => 'pdo_pgsql',
                    'mysql' => 'mysqli',
                    'opcache' => 'zend opcache',
                    'xml' => 'xml',
                    'sqlite3' => 'sqlite3',
                    default => str_replace('-', '_', $ext),
                };
                $isInstalled = in_array(strtolower($moduleName), $loaded, true)
                    || in_array(strtolower($ext), $loaded, true)
                    || is_file("/etc/php/{$version}/mods-available/{$ext}.ini");

                $liveVer = $loadedVersions[strtolower($moduleName)]
                    ?? $loadedVersions[strtolower($ext)]
                    ?? ($aptMeta['version'] ?? null);

                $result[$ext] = [
                    'label' => $meta['label'] ?? ("php{$version}-{$ext}"),
                    'module' => $moduleName,
                    'desc' => $meta['desc'] ?? ($aptMeta['desc'] ?? ''),
                    'installed' => $isInstalled,
                    'version' => is_string($liveVer) && $liveVer !== '' ? $liveVer : null,
                ];
            }
        }

        // Fallback (Windows dev / apt-cache unavailable)
        if ($result === []) {
            foreach ($curated as $ext => $meta) {
                $result[$ext] = [
                    'label' => $meta['label'],
                    'module' => $meta['module'],
                    'desc' => $meta['desc'],
                    'installed' => in_array(strtolower($meta['module']), $loaded, true),
                    'version' => $version . '.x',
                ];
            }
        }

        uasort($result, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return $result;
    }

    /**
     * Return lowercase module_name => version map from the target PHP binary.
     *
     * @return array<string, string>
     */
    public static function loadedModuleVersions(string $version): array
    {
        if (! in_array($version, self::SUPPORTED_VERSIONS, true) || PHP_OS_FAMILY === 'Windows') {
            return [];
        }
        $bin = "/usr/bin/php{$version}";
        if (! is_executable($bin)) {
            return [];
        }
        $probe = '$r=[];foreach(get_loaded_extensions() as $e){$v=phpversion($e);if(is_string($v)&&$v!==""){$r[strtolower($e)]=$v;}}echo json_encode($r);';
        $raw = trim((string) \rivo_shell_exec(escapeshellarg($bin) . ' -r ' . escapeshellarg($probe) . ' 2>/dev/null'));
        $decoded = $raw !== '' ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : [];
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
        $out = trim((string) \rivo_shell_exec(escapeshellarg($bin) . ' -m 2>/dev/null'));
        if ($out === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $l): string => strtolower(trim($l)),
            explode("\n", $out)
        ), static fn (string $l): bool => $l !== '' && ! str_starts_with($l, '[')));
    }

    /**
     * Read current live effective php.ini limits for a PHP version directly from its FPM php.ini + conf.d/*.ini.
     *
     * @return array{
     *     memory_limit: string,
     *     upload_max_filesize: string,
     *     post_max_size: string,
     *     max_execution_time: string,
     *     max_input_time: string,
     *     max_input_vars: string,
     *     max_file_uploads: string,
     *     date_timezone: string,
     *     display_errors: bool,
     *     opcache_enable: bool,
     *     opcache_memory: string,
     *     disable_functions: string
     * }
     */
    public static function readIniSettings(string $version): array
    {
        $defaults = [
            'memory_limit' => '128M',
            'upload_max_filesize' => '2M',
            'post_max_size' => '8M',
            'max_execution_time' => '30',
            'max_input_time' => '60',
            'max_input_vars' => '1000',
            'max_file_uploads' => '20',
            'date_timezone' => 'UTC',
            'display_errors' => false,
            'opcache_enable' => true,
            'opcache_memory' => '128',
            'opcache_max_files' => '10000',
            'opcache_revalidate_freq' => '2',
            'disable_functions' => '',
        ];
        if (! in_array($version, self::SUPPORTED_VERSIONS, true) || PHP_OS_FAMILY === 'Windows') {
            return $defaults;
        }

        // 1. Query the real effective FPM configuration via the target PHP binary itself
        $bin = "/usr/bin/php{$version}";
        $fpmIni = "/etc/php/{$version}/fpm/php.ini";
        $confDir = "/etc/php/{$version}/fpm/conf.d";
        if (is_executable($bin) && is_readable($fpmIni)) {
            $probe = 'echo json_encode(['
                . '"memory_limit"=>ini_get("memory_limit"),'
                . '"upload_max_filesize"=>ini_get("upload_max_filesize"),'
                . '"post_max_size"=>ini_get("post_max_size"),'
                . '"max_execution_time"=>ini_get("max_execution_time"),'
                . '"max_input_time"=>ini_get("max_input_time"),'
                . '"max_input_vars"=>ini_get("max_input_vars"),'
                . '"max_file_uploads"=>ini_get("max_file_uploads"),'
                . '"date_timezone"=>ini_get("date.timezone"),'
                . '"display_errors"=>ini_get("display_errors"),'
                . '"opcache_enable"=>ini_get("opcache.enable"),'
                . '"opcache_memory"=>ini_get("opcache.memory_consumption"),'
                . '"opcache_max_files"=>ini_get("opcache.max_accelerated_files"),'
                . '"opcache_revalidate_freq"=>ini_get("opcache.revalidate_freq"),'
                . '"disable_functions"=>ini_get("disable_functions")'
                . ']);';
            $cmd = 'PHP_INI_SCAN_DIR=' . escapeshellarg($confDir)
                . ' ' . escapeshellarg($bin)
                . ' -c ' . escapeshellarg($fpmIni)
                . ' -r ' . escapeshellarg($probe) . ' 2>/dev/null';
            $raw = trim((string) \rivo_shell_exec($cmd));
            $decoded = $raw !== '' ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach (['memory_limit', 'upload_max_filesize', 'post_max_size', 'max_input_time', 'max_input_vars', 'max_file_uploads', 'opcache_memory', 'opcache_max_files', 'opcache_revalidate_freq'] as $k) {
                    if (isset($decoded[$k]) && is_string($decoded[$k]) && $decoded[$k] !== '') {
                        $defaults[$k] = $decoded[$k];
                    }
                }
                // PHP CLI always forces max_execution_time=0, so read the real FPM value from ini files below
                if (isset($decoded['date_timezone']) && is_string($decoded['date_timezone']) && trim($decoded['date_timezone']) !== '') {
                    $defaults['date_timezone'] = trim($decoded['date_timezone']);
                }
                if (isset($decoded['disable_functions']) && is_string($decoded['disable_functions'])) {
                    $defaults['disable_functions'] = trim($decoded['disable_functions']);
                }
                if (isset($decoded['display_errors'])) {
                    $de = strtolower(trim((string) $decoded['display_errors']));
                    $defaults['display_errors'] = in_array($de, ['1', 'on', 'true', 'yes'], true);
                }
                if (isset($decoded['opcache_enable'])) {
                    $oe = strtolower(trim((string) $decoded['opcache_enable']));
                    $defaults['opcache_enable'] = in_array($oe, ['1', 'on', 'true', 'yes'], true);
                }
                foreach ([$fpmIni, "{$confDir}/99-rivocp-custom.ini"] as $execFile) {
                    if (! is_readable($execFile)) {
                        continue;
                    }
                    foreach (@file($execFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ln) {
                        $t = trim($ln);
                        if ($t !== '' && ! str_starts_with($t, ';') && preg_match('/^max_execution_time\s*=\s*(\d+)/i', $t, $m)) {
                            $defaults['max_execution_time'] = $m[1];
                        }
                    }
                }

                return $defaults;
            }
        }

        // 2. Fallback: parse FPM php.ini + all conf.d/*.ini files directly
        $files = [$fpmIni];
        foreach (glob("{$confDir}/*.ini") ?: [] as $f) {
            $files[] = $f;
        }
        $keyMap = [
            'memory_limit' => 'memory_limit',
            'upload_max_filesize' => 'upload_max_filesize',
            'post_max_size' => 'post_max_size',
            'max_execution_time' => 'max_execution_time',
            'max_input_time' => 'max_input_time',
            'max_input_vars' => 'max_input_vars',
            'max_file_uploads' => 'max_file_uploads',
            'date.timezone' => 'date_timezone',
            'opcache.memory_consumption' => 'opcache_memory',
            'disable_functions' => 'disable_functions',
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
                $v = trim($v, "\"' ");
                if (isset($keyMap[$k])) {
                    $defaults[$keyMap[$k]] = $v;
                } elseif ($k === 'display_errors') {
                    $defaults['display_errors'] = in_array(strtolower($v), ['1', 'on', 'true', 'yes'], true);
                } elseif ($k === 'opcache.enable') {
                    $defaults['opcache_enable'] = in_array(strtolower($v), ['1', 'on', 'true', 'yes'], true);
                }
            }
        }

        return $defaults;
    }
}
