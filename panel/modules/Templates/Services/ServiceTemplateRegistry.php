<?php

namespace RivoCP\Templates\Services;

class ServiceTemplateRegistry
{
    /**
     * Curated allowlist of editable service master templates under server/conf/.
     *
     * @return array<string, array{label: string, category: string, service: string, description: string, variables: array<string, string>}>
     */
    public static function catalog(): array
    {
        $webVars = [
            'domain' => 'Haupt-Domain (z. B. example.org)',
            'alias' => 'Alias- / Subdomains (z. B. www.example.org)',
            'server_names' => 'Komma-getrennte Domainliste (Caddy)',
            'document_root' => 'Basisverzeichnis (/var/www/clients/client1/web1)',
            'web_document_root' => 'Web-Verzeichnis (.../web)',
            'system_user' => 'Linux-Systembenutzer (web1)',
            'system_group' => 'Linux-Systemgruppe (client1)',
            'ssl_enabled' => 'TLS/SSL aktiv (bool)',
            'ssl_crt_file' => 'Pfad zum TLS-Zertifikat (.crt)',
            'ssl_key_file' => 'Pfad zum TLS-Private-Key (.key)',
            'fpm_socket' => 'PHP-FPM Unix-Socket (/var/lib/php8.5-fpm/web1.sock)',
            'acme_webroot' => 'ACME Challenge Webroot',
            'nginx_directives' => 'Domain-spezifische NGINX-Direktiven',
            'apache_directives' => 'Domain-spezifische Apache2-Direktiven',
            'caddy_directives' => 'Domain-spezifische Caddyfile-Direktiven',
        ];

        return [
            'nginx_vhost.conf.master' => [
                'label' => 'NGINX Website VHost',
                'category' => 'web',
                'service' => 'nginx',
                'description' => 'Standard-VHost für NGINX-Websites (HTTP/2, HTTP/3 QUIC, TLS 1.2/1.3, PHP-FPM).',
                'variables' => $webVars,
            ],
            'caddy_vhost.conf.master' => [
                'label' => 'Caddy Website VHost',
                'category' => 'web',
                'service' => 'caddy',
                'description' => 'Caddyfile-Site-Block mit Auto-HTTPS, HTTP/3 QUIC, Zstd/Gzip und PHP-FPM.',
                'variables' => $webVars,
            ],
            'vhost.conf.master' => [
                'label' => 'Apache2 Website VHost',
                'category' => 'web',
                'service' => 'apache2',
                'description' => 'Standard-VirtualHost für Apache2-Websites und Hybrid-Backend.',
                'variables' => $webVars,
            ],
            'nginx_apache_proxy_vhost.conf.master' => [
                'label' => 'NGINX → Apache2 Hybrid Proxy',
                'category' => 'web',
                'service' => 'nginx',
                'description' => 'Reverse-Proxy-Frontend für den Hybrid-Modus (NGINX QUIC → Apache2).',
                'variables' => $webVars,
            ],
            'nginx_apps.vhost.master' => [
                'label' => 'NGINX Apps VHost (:8081)',
                'category' => 'web',
                'service' => 'nginx',
                'description' => 'VHost für serverweite Web-Tools (/phpmyadmin, /webmail).',
                'variables' => [
                    'apps_vhost_ip' => 'Listen-IP',
                    'apps_vhost_port' => 'Listen-Port (8081)',
                    'apps_vhost_servername' => 'Hostname',
                    'apps_vhost_dir' => 'Webroot',
                    'fpm_socket' => 'PHP-FPM Socket',
                ],
            ],
            'php_fpm_pool.conf.master' => [
                'label' => 'PHP-FPM Pool',
                'category' => 'web',
                'service' => 'php-fpm',
                'description' => 'Gehärteter PHP-FPM-Pool pro Website (open_basedir, expose_php=off, pm-Tuning).',
                'variables' => [
                    'fpm_pool' => 'Pool-Name (web1)',
                    'fpm_socket' => 'Unix-Socket-Pfad',
                    'fpm_user' => 'Systembenutzer',
                    'fpm_group' => 'Systemgruppe',
                    'pm' => 'Prozessmanager (ondemand/dynamic/static)',
                    'pm_max_children' => 'Max. Worker-Prozesse',
                    'pm_max_requests' => 'Max. Requests pro Worker',
                    'document_root' => 'Website-Basisverzeichnis',
                    'domain' => 'Domain-Name',
                ],
            ],
            'rspamd_worker-controller.inc.master' => [
                'label' => 'Rspamd Controller',
                'category' => 'mail',
                'service' => 'rspamd',
                'description' => 'Rspamd Controller Worker (strikt auf 127.0.0.1:11334 gebunden).',
                'variables' => [
                    'rspamd_password' => 'Gehashtes Controller-Passwort',
                ],
            ],
            'rspamd_dkim_signing.conf.master' => [
                'label' => 'Rspamd DKIM Signing',
                'category' => 'mail',
                'service' => 'rspamd',
                'description' => 'DKIM-Signaturkonfiguration für ausgehende E-Mails.',
                'variables' => [
                    'dkim_path' => 'Verzeichnis der DKIM-Private-Keys',
                    'dkim_selector' => 'DKIM-Selektor (default)',
                ],
            ],
            'rspamd_dmarc.conf.master' => [
                'label' => 'Rspamd DMARC Policy',
                'category' => 'mail',
                'service' => 'rspamd',
                'description' => 'DMARC-Prüfung und Reporting-Aktionen in Rspamd.',
                'variables' => [],
            ],
            'sieve_filter.master' => [
                'label' => 'Dovecot Sieve Filter',
                'category' => 'mail',
                'service' => 'dovecot',
                'description' => 'Master-Template für serverseitige Postfach-Filterregeln (Sieve).',
                'variables' => [
                    'move_junk' => 'Spam automatisch in Junk verschieben',
                    'autoresponder' => 'Autoresponder aktiv',
                    'custom_mailfilter' => 'Benutzerdefinierte Sieve-Regeln',
                ],
            ],
            'bind_pri.domain.master' => [
                'label' => 'BIND9 Primäre DNS-Zone',
                'category' => 'dns',
                'service' => 'bind9',
                'description' => 'Zonendatei-Template für primäre BIND9-Zonen inkl. SOA, NS, MX, TXT, CAA.',
                'variables' => [
                    'origin' => 'Zonen-Origin (example.org.)',
                    'ns' => 'Primärer Nameserver',
                    'mbox' => 'Admin-E-Mail (SOA)',
                    'serial' => 'Zonen-Seriennummer',
                    'refresh' => 'SOA Refresh',
                    'retry' => 'SOA Retry',
                    'expire' => 'SOA Expire',
                    'minimum' => 'SOA Minimum TTL',
                ],
            ],
            'bind_named.conf.local.master' => [
                'label' => 'BIND9 named.conf.local',
                'category' => 'dns',
                'service' => 'bind9',
                'description' => 'Zonen-Deklaration für BIND9 (Master & Slave Zonen).',
                'variables' => [
                    'zone' => 'Zonen-Name',
                    'zonefile_path' => 'Pfad zur Zonendatei',
                ],
            ],
        ];
    }

    public static function isAllowed(string $templateName): bool
    {
        return array_key_exists($templateName, self::catalog());
    }

    public static function masterDir(): string
    {
        if (is_dir('/usr/local/rivocp/server/conf')) {
            return '/usr/local/rivocp/server/conf';
        }

        return dirname(base_path()).DIRECTORY_SEPARATOR.'server'.DIRECTORY_SEPARATOR.'conf';
    }

    public static function customDir(): string
    {
        if (is_dir('/usr/local/rivocp/server')) {
            return '/usr/local/rivocp/server/conf-custom';
        }

        return dirname(base_path()).DIRECTORY_SEPARATOR.'server'.DIRECTORY_SEPARATOR.'conf-custom';
    }

    public static function readMaster(string $templateName): string
    {
        if (! self::isAllowed($templateName)) {
            return '';
        }
        $path = self::masterDir().DIRECTORY_SEPARATOR.$templateName;

        return is_file($path) ? (string) file_get_contents($path) : '';
    }

    /**
     * Validate syntax, tag balance, and mandatory security invariants before saving.
     *
     * @return list<string>
     */
    public static function validate(string $templateName, string $content): array
    {
        $errors = [];

        if (! self::isAllowed($templateName)) {
            return ["Unbekanntes oder nicht freigegebenes Template: {$templateName}"];
        }

        if (trim($content) === '') {
            $errors[] = 'Das Template darf nicht leer sein.';
        }

        $ifOpen = preg_match_all('/<tmpl_if\b/i', $content);
        $ifClose = preg_match_all('/<\/tmpl_if>/i', $content);
        if ($ifOpen !== $ifClose) {
            $errors[] = "Unausgeglichene <tmpl_if>-Tags ({$ifOpen} geöffnet, {$ifClose} geschlossen).";
        }

        $loopOpen = preg_match_all('/<tmpl_loop\b/i', $content);
        $loopClose = preg_match_all('/<\/tmpl_loop>/i', $content);
        if ($loopOpen !== $loopClose) {
            $errors[] = "Unausgeglichene <tmpl_loop>-Tags ({$loopOpen} geöffnet, {$loopClose} geschlossen).";
        }

        if (preg_match('/<tmpl_(?:var|if|loop)\b[^>]*\r?\n/i', $content)) {
            $errors[] = 'Ungeschlossenes <tmpl_*>-Tag gefunden (fehlendes ">").';
        }

        if (preg_match('/<tmpl_(?:var|if|loop)\s+name=(?:\'\'|"")/i', $content)) {
            $errors[] = 'Leerer Variablenname in <tmpl_* name=""> gefunden.';
        }

        // Security guardrails
        if (stripos($content, 'DES-CBC3-SHA') !== false) {
            $errors[] = 'Sicherheitsregel: Schwache 3DES-Cipher (DES-CBC3-SHA / SWEET32) sind nicht erlaubt.';
        }
        if (stripos($content, 'magic_quotes_gpc') !== false) {
            $errors[] = 'Veraltete PHP-5-Direktive "magic_quotes_gpc" ist nicht erlaubt.';
        }
        if (stripos($content, '!TLSv1.2') !== false) {
            $errors[] = 'Sicherheitsregel: "!TLSv1.2" würde TLS 1.2 deaktivieren und ist nicht erlaubt.';
        }

        return $errors;
    }

    /**
     * Render a live dry-run preview with realistic sample values (matching rivocpd engine behavior).
     */
    public static function preview(string $templateName, string $content, string $sampleDomain = 'example.org'): string
    {
        $domain = preg_replace('/[^a-zA-Z0-9.-]/', '', strtolower(trim($sampleDomain))) ?: 'example.org';
        $vars = [
            'domain' => $domain,
            'alias' => 'www.'.$domain,
            'server_names' => $domain.', www.'.$domain,
            'ip_address' => '*',
            'http_port' => '80',
            'https_port' => '443',
            'ipv6_wildcard' => true,
            'nginx_full_version' => '1.27.0',
            'document_root' => '/var/www/clients/client1/web1',
            'web_document_root' => '/var/www/clients/client1/web1/web',
            'system_user' => 'web1',
            'system_group' => 'client1',
            'acme_webroot' => '/usr/local/rivocp/interface/acme',
            'ssl_enabled' => true,
            'ssl_hsts' => true,
            'rewrite_to_https' => true,
            'ssl_cert' => "/var/www/clients/client1/web1/ssl/{$domain}-le.crt",
            'ssl_key' => "/var/www/clients/client1/web1/ssl/{$domain}-le.key",
            'ssl_crt_file' => "/var/www/clients/client1/web1/ssl/{$domain}-le.crt",
            'ssl_key_file' => "/var/www/clients/client1/web1/ssl/{$domain}-le.key",
            'php_socket' => '/var/lib/php8.5-fpm/web1.sock',
            'fpm_socket' => '/var/lib/php8.5-fpm/web1.sock',
            'fpm_pool' => 'web1',
            'fpm_user' => 'web1',
            'fpm_group' => 'client1',
            'fpm_listen_user' => 'www-data',
            'fpm_listen_group' => 'www-data',
            'fpm_listen_mode' => '0660',
            'use_socket' => true,
            'pm' => 'ondemand',
            'pm_max_children' => '10',
            'pm_process_idle_timeout' => '10',
            'pm_max_requests' => '500',
            'nginx_directives' => '# (Domain NGINX directives)',
            'apache_directives' => '# (Domain Apache2 directives)',
            'caddy_directives' => '# (Domain Caddy directives)',
            'rspamd_password' => '$2$demo_hashed_password',
            'origin' => $domain.'.',
            'ns' => 'ns1.'.$domain.'.',
            'mbox' => 'hostmaster.'.$domain.'.',
            'serial' => date('Ymd').'01',
            'refresh' => '7200',
            'retry' => '540',
            'expire' => '604800',
            'minimum' => '3600',
        ];

        $out = $content;
        for ($i = 0; $i < 6; $i++) {
            $next = preg_replace_callback(
                '/<tmpl_if\s+name=[\'"]([^\'"]+)[\'"][^>]*>(.*?)(?:<tmpl_else>(.*?))?<\/tmpl_if>/si',
                static function (array $m) use ($vars): string {
                    $val = $vars[$m[1]] ?? false;
                    $truthy = is_bool($val) ? $val : (! empty($val) && ! in_array(strtolower((string) $val), ['n', 'no', '0', 'false'], true));

                    return $truthy ? $m[2] : ($m[3] ?? '');
                },
                $out
            );
            if ($next === null || $next === $out) {
                break;
            }
            $out = $next;
        }

        $rendered = preg_replace_callback(
            '/[<\{]tmpl_var\s+name=[\'"]([^\'"]+)[\'"]\s*\/?[>\}]/i',
            static fn (array $m): string => isset($vars[$m[1]]) ? (string) $vars[$m[1]] : '',
            $out
        );

        return $rendered ?? $out;
    }

    /**
     * Compute a lightweight line-by-line diff between master and custom template.
     *
     * @return list<array{type: 'same'|'added'|'removed', line: string}>
     */
    public static function diff(string $master, string $custom): array
    {
        $a = preg_split('/\r\n|\r|\n/', $master) ?: [];
        $b = preg_split('/\r\n|\r|\n/', $custom) ?: [];
        $max = max(count($a), count($b));
        $result = [];

        for ($i = 0; $i < $max; $i++) {
            $la = $a[$i] ?? null;
            $lb = $b[$i] ?? null;
            if ($la === $lb && $la !== null) {
                $result[] = ['type' => 'same', 'line' => $la];
            } else {
                if ($la !== null) {
                    $result[] = ['type' => 'removed', 'line' => $la];
                }
                if ($lb !== null) {
                    $result[] = ['type' => 'added', 'line' => $lb];
                }
            }
        }

        return $result;
    }
}
