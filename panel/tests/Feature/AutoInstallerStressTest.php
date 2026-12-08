<?php

namespace Tests\Feature;

use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * RivoCP AutoInstaller Verification & Stress Test Suite.
 *
 * Covers:
 * 1. PHP & Bash syntax verification across every file in rivocp-autoinstaller
 * 2. Runtime parity & security invariant audit (Trivy cache, no MemoryMax=128M,
 *    Beszel zero-login SSO + USER_CREATION=false, CrowdSec LAPI :8085, dbrivocp,
 *    atomic rivocp-update rollback, zero legacy /usr/local/ispconfig runtime paths)
 * 3. OS class autoload & instantiation matrix across Debian 11/12/13 & Ubuntu 22.04/24.04/26.04
 * 4. Combinatorial CLI flag fuzzing & stress test (500+ combinations)
 * 5. High-load RivoCPLog / PXBashColor adversarial payload stress test (2,000 messages)
 * 6. MySQL password escaping & SQL query safety verification across OS subclasses
 */
class AutoInstallerStressTest extends TestCase
{
    private ?string $installerDir = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installerDir = $this->resolveInstallerDir();
        if ($this->installerDir === null) {
            $this->markTestSkipped('rivocp-autoinstaller directory not mounted/present.');
        }
    }

    private function resolveInstallerDir(): ?string
    {
        $candidates = array_filter([
            getenv('RIVOCP_AUTOINSTALLER_DIR') ?: null,
            '/autoinstaller',
            dirname(base_path(), 2) . DIRECTORY_SEPARATOR . 'rivocp-autoinstaller',
        ]);

        foreach ($candidates as $dir) {
            if (is_dir($dir) && is_file($dir . DIRECTORY_SEPARATOR . 'rivocp.ai.php')) {
                return realpath($dir) ?: $dir;
            }
        }

        return null;
    }

    private function bootstrapInstallerClasses(): void
    {
        if (! defined('APP_DIR')) {
            define('APP_DIR', $this->installerDir);
        }
        if (! defined('LIB_DIR')) {
            define('LIB_DIR', $this->installerDir . DIRECTORY_SEPARATOR . 'lib');
        }
        if (! defined('LOG_DIR')) {
            define('LOG_DIR', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp-ai-test-logs');
        }
        if (! defined('TMP_DIR')) {
            define('TMP_DIR', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp-ai-test-tmp');
        }
        if (! defined('CACHE_DIR')) {
            define('CACHE_DIR', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp-ai-test-cache');
        }

        if (! class_exists('RivoCP', false)) {
            require_once LIB_DIR . DIRECTORY_SEPARATOR . 'class.RivoCP.inc.php';
        }
    }

    public function test_all_autoinstaller_php_files_pass_syntax_lint(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->installerDir, \FilesystemIterator::SKIP_DOTS)
        );

        $phpFiles = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR)) {
                    continue;
                }
                $phpFiles[] = $file->getPathname();
            }
        }

        $this->assertGreaterThanOrEqual(15, count($phpFiles), 'Expected at least 15 PHP files in rivocp-autoinstaller');

        foreach ($phpFiles as $file) {
            $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1';
            $output = [];
            $exitCode = 0;
            exec($cmd, $output, $exitCode);
            $this->assertSame(0, $exitCode, "PHP syntax error in {$file}: " . implode("\n", $output));
        }
    }

    public function test_shell_scripts_hardening_and_parity_invariants(): void
    {
        $aiSh = file_get_contents($this->installerDir . '/rivocp-ai.sh');
        $updateSh = file_get_contents($this->installerDir . '/rivocp-update.sh');
        $debianOs = file_get_contents($this->installerDir . '/lib/os/class.RivoCPDebianOS.inc.php');

        $this->assertNotFalse($aiSh);
        $this->assertNotFalse($updateSh);
        $this->assertNotFalse($debianOs);

        // Strict Bash safety mode
        $this->assertStringContainsString('set -euo pipefail', $aiSh);
        $this->assertStringContainsString('set -euo pipefail', $updateSh);

        // Root guard & atomic temp cleanup in updater
        $this->assertStringContainsString('id -u', $aiSh);
        $this->assertStringContainsString('id -u', $updateSh);
        $this->assertStringContainsString('chmod 0700 "$TMPDIR"', $updateSh);
        $this->assertStringContainsString("trap 'rm -rf \"\$TMPDIR\"' EXIT INT TERM", $updateSh);
        $this->assertStringContainsString('--version', $updateSh, 'Updater must verify new rivocpd binary before cutover');
        $this->assertStringContainsString('.bak', $updateSh, 'Updater must keep rollback backup binary');

        // Live parity invariants in RivoCPDebianOS
        $this->assertStringNotContainsString('MemoryMax=128M', $debianOs, 'rivocpd.service must NOT cap MemoryMax=128M (breaks Trivy mmap DB)');
        $this->assertStringContainsString('TRIVY_CACHE_DIR=/var/cache/trivy', $debianOs);
        $this->assertStringContainsString('/usr/local/bin/testssl.sh', $debianOs);
        $this->assertStringContainsString('USER_CREATION=false', $debianOs);
        $this->assertStringContainsString('127.0.0.1:8091', $debianOs, 'Beszel Hub must bind internally to 127.0.0.1:8091');
        $this->assertStringContainsString('rivocp-sso.html', $debianOs, 'Beszel zero-login SSO bridge must be deployed');
        $this->assertStringContainsString('beszel-agent', $debianOs, 'beszel-agent must be installed');
        $this->assertStringContainsString('127.0.0.1:8085', $debianOs, 'CrowdSec LAPI must move off :8080 to :8085');
        $this->assertStringContainsString('dbrivocp', $debianOs, 'Default database must be dbrivocp');

        // No legacy /usr/local/ispconfig runtime paths in updater or bootstrapper
        $this->assertStringNotContainsString('/usr/local/ispconfig', $aiSh);
        $this->assertStringNotContainsString('/usr/local/ispconfig', $updateSh);
    }

    public function test_os_class_hierarchy_and_package_lists_across_supported_distros(): void
    {
        $this->bootstrapInstallerClasses();

        $distros = [
            'RivoCPDebian11OS' => '7.4',
            'RivoCPDebian12OS' => '8.2',
            'RivoCPDebian13OS' => '8.4',
            'RivoCPUbuntu2204OS' => '8.1',
            'RivoCPUbuntu2404OS' => '8.3',
            'RivoCPUbuntu2604OS' => '8.4',
        ];

        $sections = ['base', 'first', 'mail', 'ftp', 'stats', 'unknown_section'];

        foreach ($distros as $className => $expectedMinPhp) {
            $this->assertTrue(class_exists($className), "Autoloader failed to load {$className}");
            $ref = new ReflectionClass($className);
            $this->assertTrue($ref->isSubclassOf('RivoCPDebianOS'), "{$className} must extend RivoCPDebianOS");

            // Instantiate without running constructor side-effects
            $instance = $ref->newInstanceWithoutConstructor();

            $pkgMethod = new ReflectionMethod($className, 'getPackagesToInstall');
            $pkgMethod->setAccessible(true);

            foreach ($sections as $section) {
                $pkgs = $pkgMethod->invoke($instance, $section);
                $this->assertIsArray($pkgs, "{$className}::getPackagesToInstall('{$section}') must return array");

                // Ensure no EOL / removed packages sneak back in
                foreach (['mcrypt', 'libruby', 'awstats', 'postgrey'] as $forbidden) {
                    $this->assertNotContains(
                        $forbidden,
                        $pkgs,
                        "Removed/EOL package '{$forbidden}' found in {$className} section '{$section}'"
                    );
                }

                // Every package name must be a non-empty valid APT token
                foreach ($pkgs as $pkg) {
                    $this->assertIsString($pkg);
                    $this->assertMatchesRegularExpression(
                        '/^[a-z0-9][a-z0-9+.:\/-]+$/i',
                        $pkg,
                        "Invalid APT package token '{$pkg}' in {$className}::{$section}"
                    );
                }
            }

            // Verify system PHP version helper returns a valid X.Y version
            if ($ref->hasMethod('getSystemPHPVersion')) {
                $phpMethod = $ref->getMethod('getSystemPHPVersion');
                $phpMethod->setAccessible(true);
                $sysPhp = (string) $phpMethod->invoke($instance);
                $this->assertMatchesRegularExpression('/^\d+\.\d+$/', $sysPhp, "{$className}::getSystemPHPVersion() invalid: {$sysPhp}");
            }
        }

        // Verify Enterprise Linux 9 & 10 DNF classes autoload and return valid package lists
        foreach (['RivoCPEl9OS', 'RivoCPEl10OS'] as $elClass) {
            $this->assertTrue(class_exists($elClass), "Autoloader failed to load {$elClass}");
            $ref = new ReflectionClass($elClass);
            $this->assertTrue($ref->isSubclassOf('RivoCPElOS'), "{$elClass} must extend RivoCPElOS");
            $inst = $ref->newInstanceWithoutConstructor();
            $pkgMethod = new ReflectionMethod($elClass, 'getPackagesToInstall');
            $pkgMethod->setAccessible(true);
            $firstPkgs = $pkgMethod->invoke($inst, 'first');
            $this->assertContains('mariadb-server', $firstPkgs);
            $this->assertContains('postfix', $firstPkgs);
        }
    }

    public function test_cli_flag_combinatorial_stress_test_500_permutations(): void
    {
        $this->bootstrapInstallerClasses();

        $origGet = $_GET ?? [];

        try {
            $webFlags = [[], ['use-nginx' => true], ['use-hybrid' => true], ['no-web' => true]];
            $idsFlags = [[], ['ids' => 'crowdsec'], ['ids' => 'fail2ban'], ['ids' => 'none'], ['ids' => 'invalid;rm -rf /']];
            $mailFlags = [[], ['no-mail' => true], ['webmail' => 'snappymail'], ['webmail' => 'roundcube'], ['webmail' => 'none'], ['roundcube' => true]];
            $phpFlags = [[], ['use-php' => 'system'], ['use-php' => '8.3,8.4,8.5'], ['use-php' => '7.4, 8.2'], ['use-php' => '99.9,invalid']];
            $extraFlags = [[], ['beszel' => true, 'no-panel' => true], ['use-ftp-ports' => '40110-40210']];

            $tested = 0;
            foreach ($webFlags as $wf) {
                foreach ($idsFlags as $if) {
                    foreach ($mailFlags as $mf) {
                        foreach ($phpFlags as $pf) {
                            foreach ($extraFlags as $ef) {
                                $_GET = array_merge($wf, $if, $mf, $pf, $ef);

                                // IDS must always fall back safely to crowdsec/fail2ban/none
                                $ids = \RivoCP::getIDSMode();
                                $this->assertContains($ids, ['crowdsec', 'fail2ban', 'none']);

                                // Webmail must always be one of the 3 allowed clients
                                $webmail = \RivoCP::getWebmailClient();
                                $this->assertContains($webmail, ['snappymail', 'roundcube', 'none']);

                                // Go Agent is always true
                                $this->assertTrue(\RivoCP::wantsGoAgent());

                                // Panel v2 requires both web and panel enabled
                                $expectedPanel = empty($_GET['no-web']) && empty($_GET['no-panel']);
                                $this->assertSame($expectedPanel, \RivoCP::wantsPanelV2());

                                // FTP passive ports
                                $ftpPorts = \RivoCP::getFTPPassivePorts();
                                if (isset($_GET['use-ftp-ports'])) {
                                    $this->assertSame(['from' => 40110, 'to' => 40210], $ftpPorts);
                                } else {
                                    $this->assertFalse($ftpPorts);
                                }

                                // PHP versions never accept arbitrary injection
                                $phps = \RivoCP::wantsPHP();
                                if (is_array($phps)) {
                                    foreach ($phps as $v) {
                                        $this->assertMatchesRegularExpression('/^\d+\.\d+$/', $v);
                                    }
                                }

                                $tested++;
                            }
                        }
                    }
                }
            }

            $this->assertGreaterThanOrEqual(500, $tested, 'Combinatorial stress test must cover >= 500 flag combinations');
        } finally {
            $_GET = $origGet;
        }
    }

    public function test_rivocp_log_and_bash_color_adversarial_stress_2000_messages(): void
    {
        $this->bootstrapInstallerClasses();

        \RivoCPLog::setLogPriority(\RivoCPLog::PRIO_ERROR);

        $adversarialPayloads = [
            'Press <ENTER> to continue with {FW}bold{NC}',
            'Unknown color tag {INVALID_TAG} and <script>alert(1)</script>',
            'APT output: Setting up php8.5-fpm (8.5.13-1+0~2026) ... <none>',
            'Unclosed braces {{{ and brackets <<< >>> %s %d %n',
            "Unicode & emojis: ✓ → ⚠ ✗ ⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏ — Umlaute äöüß",
        ];

        $start = microtime(true);
        ob_start();
        try {
            for ($i = 0; $i < 2000; $i++) {
                $payload = $adversarialPayloads[$i % count($adversarialPayloads)] . " #{$i}";
                // Must never throw PXBashColor unknown tag exceptions
                \RivoCPLog::info($payload, false);
                \RivoCPLog::warn($payload, false);
            }
        } finally {
            ob_end_clean();
        }
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(5.0, $elapsed, "2,000 adversarial RivoCPLog calls took too long: {$elapsed}s");
    }

    public function test_mysql_root_password_escaping_handles_special_chars_safely(): void
    {
        $this->bootstrapInstallerClasses();

        $ref = new ReflectionClass('RivoCPDebian12OS');
        $instance = $ref->newInstanceWithoutConstructor();
        $method = $ref->getMethod('getMySQLUserQueries');
        $method->setAccessible(true);

        $trickyPw = "p'a\\ss\"word!@#";
        $queries = $method->invoke($instance, $trickyPw);

        $this->assertIsArray($queries);
        $setPwQuery = '';
        foreach ($queries as $q) {
            if (str_contains($q, 'SET PASSWORD')) {
                $setPwQuery = $q;
                break;
            }
        }

        $this->assertNotEmpty($setPwQuery, 'Expected SET PASSWORD query in RivoCPDebian12OS::getMySQLUserQueries()');
        // Must preserve escaped single quote (\') and escaped backslash (\\), NOT strip them into bare \
        $this->assertStringContainsString("p\\'a\\\\ss", $setPwQuery, 'MySQL password escaping corrupted quote/backslash characters!');
    }
}
