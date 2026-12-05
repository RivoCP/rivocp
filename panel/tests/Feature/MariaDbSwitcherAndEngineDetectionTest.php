<?php

namespace Tests\Feature;

use RivoCP\Database\Services\DatabaseAdminAppCatalog;
use RivoCP\Database\Services\DatabaseEngineProvisioner;
use Tests\TestCase;

class MariaDbSwitcherAndEngineDetectionTest extends TestCase
{
    public function test_installed_engine_detection_filters_to_only_installed_binaries(): void
    {
        $tmpRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp-db-detect-' . uniqid('', true);
        @mkdir($tmpRoot . '/usr/sbin', 0755, true);
        @mkdir($tmpRoot . '/usr/bin', 0755, true);

        file_put_contents($tmpRoot . '/usr/sbin/mariadbd', '');
        file_put_contents($tmpRoot . '/usr/bin/dragonfly', '');

        try {
            $installed = DatabaseEngineProvisioner::installedEngineOptions(null, $tmpRoot);
            $this->assertSame(['mariadb', 'dragonfly'], array_keys($installed));

            $missing = DatabaseEngineProvisioner::missingEngineOptions($tmpRoot);
            $this->assertArrayNotHasKey('mariadb', $missing);
            $this->assertArrayNotHasKey('dragonfly', $missing);
            $this->assertArrayHasKey('postgresql', $missing);
            $this->assertArrayHasKey('redis', $missing);
            $this->assertArrayHasKey('mongodb', $missing);

            // Editing an existing record always preserves its engine even if not locally installed
            $withExisting = DatabaseEngineProvisioner::installedEngineOptions('postgresql', $tmpRoot);
            $this->assertArrayHasKey('postgresql', $withExisting);
        } finally {
            @unlink($tmpRoot . '/usr/sbin/mariadbd');
            @unlink($tmpRoot . '/usr/bin/dragonfly');
            @rmdir($tmpRoot . '/usr/sbin');
            @rmdir($tmpRoot . '/usr/bin');
            @rmdir($tmpRoot . '/usr');
            @rmdir($tmpRoot);
        }
    }

    public function test_mariadb_version_switcher_lists_lts_and_rolling_and_sanitizes_command(): void
    {
        $versions = DatabaseEngineProvisioner::mariaDbVersions();
        $this->assertArrayHasKey('12.3', $versions['lts']);
        $this->assertArrayHasKey('11.8', $versions['lts']);
        $this->assertArrayHasKey('11.4', $versions['lts']);
        $this->assertArrayHasKey('10.11', $versions['lts']);
        $this->assertArrayHasKey('13.0', $versions['rolling']);
        $this->assertArrayHasKey('12.2', $versions['rolling']);

        $cmd = DatabaseEngineProvisioner::mariaDbSwitchCommand('12.3');
        $this->assertStringContainsString('--mariadb-server-version="mariadb-12.3"', $cmd);
        $this->assertStringContainsString('mariadb-upgrade', $cmd);

        // Injection / invalid version falls back safely to 11.8
        $safe = DatabaseEngineProvisioner::mariaDbSwitchCommand('12.3; rm -rf /');
        $this->assertStringContainsString('--mariadb-server-version="mariadb-11.8"', $safe);
        $this->assertStringNotContainsString('rm -rf', $safe);

        // Dragonfly official APT command
        $dfCmd = DatabaseEngineProvisioner::installCommand('dragonfly');
        $this->assertStringContainsString('packages.dragonflydb.io/dragonfly.sources', $dfCmd);
    }

    public function test_database_admin_app_catalog_detects_installed_open_source_web_uis(): void
    {
        $this->assertSame(['adminer', 'redis-commander', 'mongo-express', 'pgadmin4'], DatabaseAdminAppCatalog::keys());

        $tmpRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp-db-apps-' . uniqid('', true);
        @mkdir($tmpRoot . '/usr/local/rivocp/apps/adminer', 0755, true);
        file_put_contents($tmpRoot . '/usr/local/rivocp/apps/adminer/index.php', '<?php');

        try {
            $this->assertTrue(DatabaseAdminAppCatalog::isInstalled('adminer', $tmpRoot));
            $this->assertFalse(DatabaseAdminAppCatalog::isInstalled('redis-commander', $tmpRoot));
            $this->assertFalse(DatabaseAdminAppCatalog::isInstalled('mongo-express', $tmpRoot));
            $this->assertFalse(DatabaseAdminAppCatalog::isInstalled('pgadmin4', $tmpRoot));

            $installed = DatabaseAdminAppCatalog::installedApps($tmpRoot);
            $this->assertCount(1, $installed);
            $this->assertSame('adminer', $installed[0]['id']);
        } finally {
            @unlink($tmpRoot . '/usr/local/rivocp/apps/adminer/index.php');
            @rmdir($tmpRoot . '/usr/local/rivocp/apps/adminer');
            @rmdir($tmpRoot . '/usr/local/rivocp/apps');
            @rmdir($tmpRoot . '/usr/local/rivocp');
            @rmdir($tmpRoot . '/usr/local');
            @rmdir($tmpRoot . '/usr');
            @rmdir($tmpRoot);
        }
    }
}
