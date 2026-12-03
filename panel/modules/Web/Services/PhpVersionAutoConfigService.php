<?php

namespace RivoCP\Web\Services;

use App\Models\ServerPhp;

class PhpVersionAutoConfigService
{
    /**
     * Supported modern PHP versions ordered newest-first.
     *
     * @return array<int, string>
     */
    public function supportedVersions(): array
    {
        return ['8.5', '8.4', '8.3', '8.2', '8.1'];
    }

    /**
     * Build a zero-config server_php preset for a given PHP version and OS family.
     *
     * @return array<string, mixed>
     */
    public function buildPreset(string $version, string $osFamily = 'debian'): array
    {
        $version = trim($version);
        $nodot = str_replace('.', '', $version);
        $sortprio = $this->sortPriorityForVersion($version);

        if ($osFamily === 'rhel') {
            return [
                'version' => $version,
                'os_family' => 'rhel',
                'name' => "PHP {$version}",
                'php_fastcgi_binary' => "/opt/remi/php{$nodot}/root/usr/bin/php-cgi",
                'php_fastcgi_ini_dir' => "/etc/opt/remi/php{$nodot}",
                'php_fpm_init_script' => "php{$nodot}-php-fpm",
                'php_fpm_ini_dir' => "/etc/opt/remi/php{$nodot}",
                'php_fpm_pool_dir' => "/etc/opt/remi/php{$nodot}/php-fpm.d",
                'php_fpm_socket_dir' => "/var/opt/remi/php{$nodot}/run/php-fpm",
                'php_cli_binary' => "/usr/bin/php{$nodot}",
                'php_jk_section' => "php{$nodot}",
                'active' => 'y',
                'sortprio' => $sortprio,
            ];
        }

        return [
            'version' => $version,
            'os_family' => 'debian',
            'name' => "PHP {$version}",
            'php_fastcgi_binary' => "/usr/bin/php-cgi{$version}",
            'php_fastcgi_ini_dir' => "/etc/php/{$version}/cgi",
            'php_fpm_init_script' => "php{$version}-fpm",
            'php_fpm_ini_dir' => "/etc/php/{$version}/fpm",
            'php_fpm_pool_dir' => "/etc/php/{$version}/fpm/pool.d",
            'php_fpm_socket_dir' => "/var/lib/php{$version}-fpm",
            'php_cli_binary' => "/usr/bin/php{$version}",
            'php_jk_section' => "php{$version}",
            'active' => 'y',
            'sortprio' => $sortprio,
        ];
    }

    /**
     * Detect all locally installed PHP-FPM versions on Debian/Ubuntu (Sury) or RHEL/Alma/Rocky (Remi).
     *
     * @return array<int, array<string, mixed>>
     */
    public function detectLocalInstalled(?string $rootPrefix = null): array
    {
        $prefix = $rootPrefix !== null ? rtrim($rootPrefix, '/\\') : '';
        $detected = [];

        // 1. Debian / Ubuntu (Sury / Ondrej PPA): /etc/php/<ver>/fpm/pool.d
        $debianPools = glob($prefix . '/etc/php/*/fpm/pool.d', GLOB_ONLYDIR) ?: [];
        foreach ($debianPools as $poolDir) {
            if (! preg_match('#/etc/php/([0-9]+\.[0-9]+)/fpm/pool\.d$#', str_replace('\\', '/', $poolDir), $m)) {
                continue;
            }
            $ver = $m[1];
            $preset = $this->buildPreset($ver, 'debian');

            // Prefer /var/lib/phpX.Y-fpm if present, otherwise /run/php
            if (! is_dir($prefix . "/var/lib/php{$ver}-fpm") && is_dir($prefix . '/run/php')) {
                $preset['php_fpm_socket_dir'] = '/run/php';
            }
            if (is_file($prefix . "/etc/init.d/php{$ver}-fpm")) {
                $preset['php_fpm_init_script'] = "/etc/init.d/php{$ver}-fpm";
            }

            $detected[$ver] = $preset;
        }

        // 2. RHEL / AlmaLinux / Rocky Linux (Remi): /etc/opt/remi/phpXY/php-fpm.d
        $remiPools = glob($prefix . '/etc/opt/remi/php*/php-fpm.d', GLOB_ONLYDIR) ?: [];
        foreach ($remiPools as $poolDir) {
            if (! preg_match('#/etc/opt/remi/php([0-9])([0-9]+)/php-fpm\.d$#', str_replace('\\', '/', $poolDir), $m)) {
                continue;
            }
            $ver = $m[1] . '.' . $m[2];
            $detected[$ver] = $this->buildPreset($ver, 'rhel');
        }

        // Sort newest PHP version first
        uksort($detected, fn (string $a, string $b) => version_compare($b, $a));

        return array_values($detected);
    }

    /**
     * Idempotently sync a list of PHP presets into server_php for a given web server node.
     *
     * @param  array<int, array<string, mixed>>  $presets
     * @return array{server_id: int, created: int, updated: int, versions: array<int, string>}
     */
    public function syncServerVersions(int $serverId, array $presets): array
    {
        $created = 0;
        $updated = 0;
        $names = [];

        foreach ($presets as $preset) {
            $name = (string) ($preset['name'] ?? '');
            $poolDir = (string) ($preset['php_fpm_pool_dir'] ?? '');
            if ($name === '' || $poolDir === '') {
                continue;
            }

            $existing = ServerPhp::query()
                ->where('server_id', $serverId)
                ->where(function ($q) use ($name, $poolDir): void {
                    $q->where('php_fpm_pool_dir', $poolDir)
                        ->orWhere('name', $name);
                })
                ->first();

            $payload = [
                'server_id' => $serverId,
                'client_id' => 0,
                'name' => $name,
                'php_fastcgi_binary' => $preset['php_fastcgi_binary'] ?? '',
                'php_fastcgi_ini_dir' => $preset['php_fastcgi_ini_dir'] ?? '',
                'php_fpm_init_script' => $preset['php_fpm_init_script'] ?? '',
                'php_fpm_ini_dir' => $preset['php_fpm_ini_dir'] ?? '',
                'php_fpm_pool_dir' => $poolDir,
                'php_fpm_socket_dir' => $preset['php_fpm_socket_dir'] ?? '',
                'php_cli_binary' => $preset['php_cli_binary'] ?? '',
                'php_jk_section' => $preset['php_jk_section'] ?? '',
                'active' => $preset['active'] ?? 'y',
                'sortprio' => (int) ($preset['sortprio'] ?? 100),
            ];

            if ($existing) {
                $existing->fill($payload)->save();
                $updated++;
            } else {
                ServerPhp::create(array_merge([
                    'sys_userid' => 1,
                    'sys_groupid' => 1,
                    'sys_perm_user' => 'riud',
                    'sys_perm_group' => 'riud',
                    'sys_perm_other' => '',
                ], $payload));
                $created++;
            }

            $names[] = $name;
        }

        return [
            'server_id' => $serverId,
            'created' => $created,
            'updated' => $updated,
            'versions' => $names,
        ];
    }

    /**
     * Auto-detect locally installed PHP-FPM versions and sync them into server_php.
     *
     * @return array{server_id: int, detected: int, created: int, updated: int, versions: array<int, string>}
     */
    public function autoDetectAndSync(int $serverId, ?string $rootPrefix = null): array
    {
        $detected = $this->detectLocalInstalled($rootPrefix);
        $result = $this->syncServerVersions($serverId, $detected);

        return array_merge(['detected' => count($detected)], $result);
    }

    /**
     * Provision standard PHP presets for any (local or remote multi-server) web node without manual path entry.
     *
     * @param  array<int, string>  $versions
     * @return array{server_id: int, created: int, updated: int, versions: array<int, string>, install_command: string}
     */
    public function provisionPresets(int $serverId, array $versions, string $osFamily = 'debian'): array
    {
        $presets = [];
        foreach ($versions as $ver) {
            $ver = trim((string) $ver);
            if ($ver === '' || ! preg_match('/^[0-9]+\.[0-9]+$/', $ver)) {
                continue;
            }
            $presets[] = $this->buildPreset($ver, $osFamily);
        }

        $result = $this->syncServerVersions($serverId, $presets);
        $result['install_command'] = $this->installCommand($versions, $osFamily);

        return $result;
    }

    /**
     * Generate the OS package installation command for installing additional PHP-FPM versions on a web node.
     *
     * @param  array<int, string>  $versions
     */
    public function installCommand(array $versions, string $osFamily = 'debian'): string
    {
        $clean = array_values(array_filter(array_map('trim', $versions), fn (string $v) => (bool) preg_match('/^[0-9]+\.[0-9]+$/', $v)));
        if ($clean === []) {
            return '';
        }

        if ($osFamily === 'rhel') {
            $pkgs = [];
            foreach ($clean as $v) {
                $nd = str_replace('.', '', $v);
                $pkgs[] = "php{$nd}-php-fpm php{$nd}-php-cli php{$nd}-php-mbstring php{$nd}-php-xml php{$nd}-php-mysqlnd php{$nd}-php-opcache php{$nd}-php-intl php{$nd}-php-gd php{$nd}-php-zip";
            }

            return 'dnf install -y ' . implode(' ', $pkgs);
        }

        $pkgs = [];
        foreach ($clean as $v) {
            $pkgs[] = "php{$v}-fpm php{$v}-cli php{$v}-common php{$v}-mbstring php{$v}-xml php{$v}-mysql php{$v}-curl php{$v}-zip php{$v}-intl php{$v}-gd php{$v}-bcmath";
        }

        return 'apt-get update && apt-get install -y ' . implode(' ', $pkgs);
    }

    private function sortPriorityForVersion(string $version): int
    {
        return match ($version) {
            '8.5' => 10,
            '8.4' => 20,
            '8.3' => 30,
            '8.2' => 40,
            '8.1' => 50,
            default => 100,
        };
    }
}
