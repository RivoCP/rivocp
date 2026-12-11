<?php

namespace App\Support;

use App\Models\Server;

/**
 * Detects which webservers (NGINX, Apache2, Caddy) are actually installed/configured
 * so UI dropdowns only offer plausible, working routing & reverse-proxy modes.
 */
final class WebServerDetector
{
    public static function isNginxAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return is_executable('/usr/sbin/nginx') || is_executable('/usr/bin/nginx');
    }

    public static function isApacheAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return is_executable('/usr/sbin/apache2') || is_executable('/usr/sbin/httpd');
    }

    public static function isCaddyAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return false;
        }

        if (is_executable('/usr/bin/caddy') || is_executable('/usr/local/bin/caddy')) {
            return true;
        }

        try {
            $srv = Server::query()->where('web_server', 1)->first();
            if ($srv && str_contains(strtolower((string) $srv->config), 'server_type=caddy')) {
                return true;
            }
        } catch (\Throwable) {
            // ignore
        }

        return false;
    }

    /**
     * Plausible website routing modes for the currently installed webserver stack.
     *
     * @return array<string, string>
     */
    public static function routingModeOptions(?string $currentValue = null): array
    {
        $hasNginx = self::isNginxAvailable();
        $hasApache = self::isApacheAvailable();
        $hasCaddy = self::isCaddyAvailable();

        $options = [];
        if ($hasNginx && $hasApache) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (NGINX → Apache2 Proxy)', 'Standard (NGINX → Apache2 Proxy)');
        } elseif ($hasNginx) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (NGINX + PHP-FPM)', 'Standard (NGINX + PHP-FPM)');
        } elseif ($hasApache) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (Apache2 + PHP-FPM)', 'Standard (Apache2 + PHP-FPM)');
        }

        if ($hasCaddy || $currentValue === 'caddy') {
            $options['caddy'] = RivoLang::label('Caddy (Auto-HTTPS & HTTP/3 QUIC)', 'Caddy (Auto-HTTPS & HTTP/3 QUIC)');
        }

        $proxyEngine = $hasCaddy && ! $hasNginx ? 'Caddy' : ($hasNginx && $hasCaddy ? 'NGINX / Caddy' : 'NGINX');
        $options['app_proxy'] = RivoLang::label("Reverse Proxy ({$proxyEngine} → Lokaler Port)", "Reverse Proxy ({$proxyEngine} → Local Port)");

        if ($options === []) {
            $options['nginx_apache_proxy'] = RivoLang::label('Standard (Webserver)', 'Standard (Webserver)');
        }

        return $options;
    }

    /**
     * Plausible reverse-proxy modes for Docker Stacks, Python Apps & Node.js Apps.
     *
     * @return array<string, string>
     */
    public static function proxyModeOptions(bool $includeTraefik = false, ?string $currentValue = null): array
    {
        $hasNginx = self::isNginxAvailable();
        $hasCaddy = self::isCaddyAvailable();

        $options = [];
        if ($hasNginx || $currentValue === 'nginx' || (! $hasNginx && ! $hasCaddy)) {
            $options['nginx'] = RivoLang::label('NGINX (HTTP/2+3 + WebSocket — Empfohlen)', 'NGINX (HTTP/2+3 + WebSocket — Recommended)');
        }
        if ($hasCaddy || $currentValue === 'caddy') {
            $options['caddy'] = RivoLang::label('Caddy (Auto-HTTPS & HTTP/3 QUIC)', 'Caddy (Auto-HTTPS & HTTP/3 QUIC)');
        }
        if ($includeTraefik) {
            $options['traefik'] = RivoLang::label('Traefik v3 (Docker-Labels + ACME)', 'Traefik v3 (Docker Labels + ACME)');
        }
        $options['none'] = RivoLang::label('Kein Proxy (nur intern)', 'No Proxy (internal only)');

        return $options;
    }

    public static function defaultProxyMode(): string
    {
        if (self::isCaddyAvailable() && ! self::isNginxAvailable()) {
            return 'caddy';
        }

        return 'nginx';
    }
}
