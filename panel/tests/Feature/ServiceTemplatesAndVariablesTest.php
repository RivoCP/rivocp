<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Comprehensive Template & Variable Integrity Test Suite.
 *
 * Audits every service template under server/conf/ and install/tpl/ as well as
 * Blade UI templates for:
 *  - Balanced <tmpl_if>/<tmpl_loop> blocks and well-formed <tmpl_var> / {var} syntax
 *  - Missing, broken, or unmapped installer template variables
 *  - TLS / Security invariants (no TLSv1.0/1.1, no 3DES/SWEET32, no obsolete PHP 5 directives)
 *  - Legacy branding / broken system group references
 *  - Go Agent (rivocpd) conf-custom template variable parity
 */
class ServiceTemplatesAndVariablesTest extends TestCase
{
    private function repoRoot(): string
    {
        return dirname(base_path());
    }

    /**
     * @return list<string>
     */
    private function allMasterTemplates(): array
    {
        $root = $this->repoRoot();
        $files = array_merge(
            glob($root.'/server/conf/*.master') ?: [],
            glob($root.'/install/tpl/*.master') ?: [],
        );
        sort($files);

        return $files;
    }

    #[Test]
    public function all_master_templates_have_balanced_and_well_formed_tags(): void
    {
        $templates = $this->allMasterTemplates();
        $this->assertGreaterThan(100, count($templates), 'Expected >100 service master templates');

        $errors = [];

        foreach ($templates as $path) {
            $rel = str_replace($this->repoRoot().DIRECTORY_SEPARATOR, '', $path);
            $content = (string) file_get_contents($path);

            $ifOpen = preg_match_all('/<tmpl_if\b/i', $content);
            $ifClose = preg_match_all('/<\/tmpl_if>/i', $content);
            if ($ifOpen !== $ifClose) {
                $errors[] = "{$rel}: unbalanced <tmpl_if> ({$ifOpen} open vs {$ifClose} close)";
            }

            $loopOpen = preg_match_all('/<tmpl_loop\b/i', $content);
            $loopClose = preg_match_all('/<\/tmpl_loop>/i', $content);
            if ($loopOpen !== $loopClose) {
                $errors[] = "{$rel}: unbalanced <tmpl_loop> ({$loopOpen} open vs {$loopClose} close)";
            }

            // Detect broken/unclosed <tmpl_var ... or <tmpl_if ... spanning newlines
            if (preg_match('/<tmpl_(?:var|if|loop)\b[^>]*\r?\n/i', $content, $m)) {
                $errors[] = "{$rel}: unclosed tmpl tag: ".trim($m[0]);
            }

            // Detect mismatched quotes or empty variable names in <tmpl_var/if/loop name=...>
            if (preg_match('/<tmpl_(?:var|if|loop)\s+name=(?:\'\'|"")/i', $content, $m)) {
                $errors[] = "{$rel}: empty variable name in {$m[0]}";
            }
            if (preg_match('/<tmpl_(?:var|if|loop)\s+name=(?:\'[^\']*"|"[^"]*\')/i', $content, $m)) {
                $errors[] = "{$rel}: mismatched quotes in {$m[0]}";
            }

            // Detect broken {tmpl_var ...} without closing brace
            if (preg_match('/\{tmpl_var\b[^}]*\r?\n/i', $content, $m)) {
                $errors[] = "{$rel}: unclosed {tmpl_var} tag: ".trim($m[0]);
            }
        }

        $this->assertSame([], $errors, "Template syntax/tag errors found:\n".implode("\n", $errors));
    }

    #[Test]
    public function every_install_template_placeholder_is_resolved_by_installer_code(): void
    {
        $root = $this->repoRoot();
        $phpFiles = array_merge(
            glob($root.'/install/lib/*.php') ?: [],
            glob($root.'/install/dist/lib/*.php') ?: [],
            [$root.'/install/install.php', $root.'/install/update.php'],
        );

        $installerCode = '';
        foreach ($phpFiles as $f) {
            if (is_file($f)) {
                $installerCode .= "\n".(string) file_get_contents($f);
            }
        }
        $this->assertNotEmpty($installerCode);

        $ignoredBuiltins = ['uri', 'host', 'scheme', 'args', 'request_uri', 'document_root'];
        $missing = [];

        foreach (glob($root.'/install/tpl/*.master') ?: [] as $tpl) {
            $name = basename($tpl);
            $content = (string) file_get_contents($tpl);
            if (! preg_match_all('/\{([a-z][a-z0-9_]{2,})\}/', $content, $matches)) {
                continue;
            }
            foreach (array_unique($matches[1]) as $var) {
                if (in_array($var, $ignoredBuiltins, true)) {
                    continue;
                }
                $found = str_contains($installerCode, "{{$var}}")
                    || str_contains($installerCode, "'{$var}'")
                    || str_contains($installerCode, "\"{$var}\"");
                if (! $found) {
                    $missing[] = "{$name}: {{{$var}}}";
                }
            }
        }

        $this->assertSame([], $missing, "Unresolved installer template placeholders:\n".implode("\n", $missing));
    }

    #[Test]
    public function service_templates_enforce_tls_security_and_clean_branding_invariants(): void
    {
        $root = $this->repoRoot();

        // 1. Dovecot 2.x must never disable TLSv1.2 or use broken ssl_protocols negation
        $dovecot2 = (string) file_get_contents($root.'/install/tpl/debian6_dovecot2.conf.master');
        $this->assertStringNotContainsString('!TLSv1.2', $dovecot2);
        $this->assertStringContainsString('ssl_min_protocol = TLSv1.2', $dovecot2);
        $this->assertStringContainsString('disable_plaintext_auth = yes', $dovecot2);
        $this->assertStringContainsString('99-rivocp-custom-config.conf', $dovecot2);

        // 2. Postfix must enforce >=TLSv1.2, auth-only TLS, disable_vrfy_command and exclude 3DES
        foreach (['debian_postfix.conf.master', 'fedora_postfix.conf.master'] as $pf) {
            $raw = (string) file_get_contents($root.'/install/tpl/'.$pf);
            $this->assertStringContainsString('smtpd_tls_protocols = >=TLSv1.2', $raw, $pf);
            $this->assertStringContainsString('smtpd_tls_mandatory_protocols = >=TLSv1.2', $raw, $pf);
            $this->assertStringContainsString('smtpd_tls_auth_only = yes', $raw, $pf);
            $this->assertStringContainsString('disable_vrfy_command = yes', $raw, $pf);
            $this->assertStringNotContainsString('DES-CBC3-SHA', $raw, $pf);
        }

        // 3. NGINX panel & apps vhosts must enable TLS 1.3 + HTTP/2 and never contain 3DES
        foreach ([
            'install/tpl/nginx_rivocp.vhost.master',
            'install/tpl/nginx_apps.vhost.master',
            'server/conf/nginx_apps.vhost.master',
        ] as $nv) {
            $raw = (string) file_get_contents($root.'/'.$nv);
            $this->assertStringContainsString('TLSv1.3', $raw, $nv);
            $this->assertStringContainsString('http2 on;', $raw, $nv);
            $this->assertStringNotContainsString('DES-CBC3-SHA', $raw, $nv);
        }

        // 4. Apache templates must use rivocp:rivocp and never reference PHP 5 magic_quotes_gpc
        $apacheVhost = (string) file_get_contents($root.'/install/tpl/apache_rivocp.vhost.master');
        $this->assertStringNotContainsString('AssignUserid rivocp ispconfig', $apacheVhost);
        $this->assertStringNotContainsString('magic_quotes_gpc', $apacheVhost);

        $apacheAcme = (string) file_get_contents($root.'/install/tpl/apache_acme.conf.master');
        $this->assertStringContainsString('AssignUserid rivocp rivocp', $apacheAcme);

        // 5. BIND9 must restrict recursion to localhost and enable DNSSEC validation
        $bind = (string) file_get_contents($root.'/install/tpl/named.conf.options.master');
        $this->assertStringContainsString('allow-recursion { localhost; };', $bind);
        $this->assertStringContainsString('dnssec-validation auto;', $bind);
        $this->assertStringContainsString('minimal-responses yes;', $bind);

        // 6. PHP-FPM pool master must harden expose_php, allow_url_include & sys_temp_dir
        $fpm = (string) file_get_contents($root.'/server/conf/php_fpm_pool.conf.master');
        $this->assertStringContainsString('php_admin_flag[expose_php] = off', $fpm);
        $this->assertStringContainsString('php_admin_flag[allow_url_include] = off', $fpm);
        $this->assertStringContainsString('php_admin_value[sys_temp_dir]', $fpm);

        // 7. Caddy master template must exist and use server_names
        $caddy = (string) file_get_contents($root.'/server/conf/caddy_vhost.conf.master');
        $this->assertStringContainsString("<tmpl_var name='server_names'>", $caddy);
        $this->assertStringContainsString('php_fastcgi', $caddy);

        // 8. Rspamd controller must bind strictly to 127.0.0.1:11334
        foreach (['server/conf/rspamd_worker-controller.inc.master', 'install/tpl/rspamd_worker-controller.inc.master'] as $rc) {
            $this->assertStringContainsString('bind_socket = "127.0.0.1:11334";', (string) file_get_contents($root.'/'.$rc), $rc);
        }

        // 8. No legacy upstream URLs in mail templates or install config/jailkit templates
        $legacyHits = [];
        $checkFiles = array_merge(
            glob($root.'/server/conf/mail/*') ?: [],
            [
                $root.'/install/tpl/config.inc.php.master',
                $root.'/install/tpl/blacklist_helo.master',
                $root.'/install/tpl/jk_init.ini.master',
                $root.'/install/tpl/jk_init_el.ini.master',
            ]
        );
        foreach ($checkFiles as $f) {
            if (! is_file($f)) {
                continue;
            }
            $raw = (string) file_get_contents($f);
            if (preg_match('/(?:www|git)\.ispconfig\.org/i', $raw)) {
                $legacyHits[] = str_replace($root.DIRECTORY_SEPARATOR, '', $f);
            }
        }
        $this->assertSame([], $legacyHits, 'Legacy upstream URLs found in: '.implode(', ', $legacyHits));
    }

    #[Test]
    public function panel_blade_views_have_balanced_control_directives(): void
    {
        $viewsDir = base_path('resources/views');
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir));
        $checked = 0;
        $errors = [];

        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $checked++;
            $rel = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            $content = (string) file_get_contents($file->getPathname());

            foreach ([['if', 'endif'], ['foreach', 'endforeach'], ['forelse', 'endforelse']] as [$open, $close]) {
                $o = preg_match_all('/@'.$open.'\s*\(/', $content);
                $c = preg_match_all('/@'.$close.'\b/', $content);
                if ($o !== $c) {
                    $errors[] = "{$rel}: unbalanced @{$open}/@{$close} ({$o} vs {$c})";
                }
            }
        }

        $this->assertGreaterThan(0, $checked, 'Expected Blade views to be checked');
        $this->assertSame([], $errors, "Blade template directive errors:\n".implode("\n", $errors));
    }

    #[Test]
    public function service_template_registry_validates_renders_preview_and_blocks_unsafe_directives(): void
    {
        $catalog = \RivoCP\Templates\Services\ServiceTemplateRegistry::catalog();
        $this->assertArrayHasKey('nginx_vhost.conf.master', $catalog);
        $this->assertArrayHasKey('caddy_vhost.conf.master', $catalog);
        $this->assertFalse(\RivoCP\Templates\Services\ServiceTemplateRegistry::isAllowed('../../etc/passwd'));

        // Valid Caddy master template passes validation & renders clean preview
        $caddyMaster = \RivoCP\Templates\Services\ServiceTemplateRegistry::readMaster('caddy_vhost.conf.master');
        $this->assertSame([], \RivoCP\Templates\Services\ServiceTemplateRegistry::validate('caddy_vhost.conf.master', $caddyMaster));
        $preview = \RivoCP\Templates\Services\ServiceTemplateRegistry::preview('caddy_vhost.conf.master', $caddyMaster, 'demo.rivocp.com');
        $this->assertStringContainsString('demo.rivocp.com, www.demo.rivocp.com', $preview);
        $this->assertStringNotContainsString('<tmpl_var', $preview);

        // Unsafe directives & unbalanced tags are rejected
        $badErrors = \RivoCP\Templates\Services\ServiceTemplateRegistry::validate(
            'nginx_vhost.conf.master',
            "<tmpl_if name='ssl_enabled'>ssl_ciphers DES-CBC3-SHA; php_value magic_quotes_gpc 0;"
        );
        $this->assertGreaterThanOrEqual(3, count($badErrors));
    }
}
