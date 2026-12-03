<?php

namespace RivoCP\Web\Services;

use App\Models\WebDomain;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Web\Models\WebSiteProfile;

/**
 * Generates modern virtual host configurations for all supported RivoCP web stacks:
 * - `nginx_apache_proxy`: NGINX frontend (TLS 1.2/1.3, HTTP/2, HTTP/3 QUIC, static cache) -> Apache2 backend (.htaccess)
 * - `nginx`: Pure NGINX + PHP-FPM
 * - `apache2`: Pure Apache2 + PHP-FPM
 * - `app_proxy`: NGINX Reverse Proxy for Node.js / Python / Go / Docker apps (with WebSocket support)
 */
class WebVhostConfigGenerator
{
    /**
     * @return array{web_stack: string, web_root: string, nginx_config: ?string, apache_config: ?string}
     */
    public function generate(WebDomain $domain, WebSiteProfile $profile, ?Certificate $cert = null): array
    {
        $baseRoot = rtrim((string) ($domain->document_root ?: '/var/www/' . $domain->domain), '/') . '/web';
        $subdir = trim((string) $profile->docroot_subdir, '/');
        $webRoot = $subdir !== '' ? "{$baseRoot}/{$subdir}" : $baseRoot;

        $fullchain = $cert?->fullchain_path ?: "/etc/rivocp/certs/{$domain->domain}/fullchain.pem";
        $privkey = $cert?->key_path ?: "/etc/rivocp/certs/{$domain->domain}/privkey.pem";

        return match ($profile->web_stack) {
            'nginx_apache_proxy' => [
                'web_stack' => 'nginx_apache_proxy',
                'web_root' => $webRoot,
                'nginx_config' => $this->renderNginxApacheProxy($domain, $profile, $webRoot, $fullchain, $privkey),
                'apache_config' => $this->renderApacheBackend($domain, $profile, $webRoot),
            ],
            'app_proxy' => [
                'web_stack' => 'app_proxy',
                'web_root' => $webRoot,
                'nginx_config' => $this->renderAppProxy($domain, $profile, $fullchain, $privkey),
                'apache_config' => null,
            ],
            'nginx' => [
                'web_stack' => 'nginx',
                'web_root' => $webRoot,
                'nginx_config' => $this->renderPureNginx($domain, $profile, $webRoot, $fullchain, $privkey),
                'apache_config' => null,
            ],
            default => [
                'web_stack' => 'apache2',
                'web_root' => $webRoot,
                'nginx_config' => null,
                'apache_config' => $this->renderApacheBackend($domain, $profile, $webRoot, 443),
            ],
        };
    }

    private function renderNginxApacheProxy(
        WebDomain $domain,
        WebSiteProfile $profile,
        string $webRoot,
        string $fullchain,
        string $privkey,
    ): string {
        $host = $profile->apache_backend_host ?: '127.0.0.1';
        $port = (int) ($profile->apache_backend_port ?: 8088);
        $ttl = $profile->static_cache_ttl ?: '30d';

        $lines = [
            'server {',
            '    listen 443 ssl;',
            '    listen [::]:443 ssl;',
        ];
        if ($profile->http2_enabled === 'y') {
            $lines[] = '    http2 on;';
        }
        if ($profile->http3_quic_enabled === 'y') {
            $lines = array_merge($lines, $this->http3QuicDirectives());
        }

        $lines[] = "    server_name {$domain->domain} www.{$domain->domain};";
        $lines[] = "    root {$webRoot};";
        $lines[] = "    ssl_certificate {$fullchain};";
        $lines[] = "    ssl_certificate_key {$privkey};";
        $lines[] = '    ssl_protocols TLSv1.2 TLSv1.3;';

        if ($profile->security_headers_enabled === 'y') {
            $lines[] = '    add_header X-Content-Type-Options "nosniff" always;';
            $lines[] = '    add_header X-Frame-Options "SAMEORIGIN" always;';
            $lines[] = '    add_header Referrer-Policy "strict-origin-when-cross-origin" always;';
        }
        if ($profile->hsts_enabled === 'y') {
            $lines[] = '    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;';
        }

        if ($profile->static_cache_enabled === 'y') {
            $lines[] = '    location ~* \.(?:jpg|jpeg|png|gif|webp|avif|svg|ico|css|js|woff|woff2)$ {';
            $lines[] = "        expires {$ttl};";
            $lines[] = '        add_header Cache-Control "public, immutable";';
            $lines[] = '        try_files $uri @apache_backend;';
            $lines[] = '    }';
        }

        $lines[] = '    location / { try_files $uri @apache_backend; }';
        $lines[] = '    location @apache_backend {';
        $lines[] = "        proxy_pass http://{$host}:{$port};";
        $lines[] = '        proxy_http_version 1.1;';
        $lines[] = '        proxy_set_header Host $host;';
        $lines[] = '        proxy_set_header X-Real-IP $remote_addr;';
        $lines[] = '        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;';
        $lines[] = '        proxy_set_header X-Forwarded-Proto $scheme;';
        $lines[] = '    }';
        $lines[] = '}';

        return implode("\n", $lines) . "\n";
    }

    private function renderApacheBackend(
        WebDomain $domain,
        WebSiteProfile $profile,
        string $webRoot,
        ?int $overridePort = null,
    ): string {
        $host = $overridePort ? '*' : ($profile->apache_backend_host ?: '127.0.0.1');
        $port = $overridePort ?? (int) ($profile->apache_backend_port ?: 8088);

        return implode("\n", [
            "<VirtualHost {$host}:{$port}>",
            "    ServerName {$domain->domain}",
            "    ServerAlias www.{$domain->domain}",
            "    DocumentRoot {$webRoot}",
            '    RemoteIPHeader X-Forwarded-For',
            "    RemoteIPInternalProxy {$profile->apache_backend_host}",
            "    <Directory {$webRoot}>",
            '        Options -Indexes +FollowSymLinks',
            '        AllowOverride All',
            '        Require all granted',
            '    </Directory>',
            '</VirtualHost>',
        ]) . "\n";
    }

    private function renderAppProxy(
        WebDomain $domain,
        WebSiteProfile $profile,
        string $fullchain,
        string $privkey,
    ): string {
        $upstream = $profile->upstream_url ?: 'http://127.0.0.1:3000';
        $lines = [
            'server {',
            '    listen 443 ssl;',
            '    listen [::]:443 ssl;',
        ];
        if ($profile->http2_enabled !== 'n') {
            $lines[] = '    http2 on;';
        }
        if ($profile->http3_quic_enabled === 'y') {
            $lines = array_merge($lines, $this->http3QuicDirectives());
        }
        $lines = array_merge($lines, [
            "    server_name {$domain->domain};",
            "    ssl_certificate {$fullchain};",
            "    ssl_certificate_key {$privkey};",
            '    ssl_protocols TLSv1.2 TLSv1.3;',
            '    location / {',
            "        proxy_pass {$upstream};",
            '        proxy_http_version 1.1;',
            '        proxy_set_header Host $host;',
            '        proxy_set_header X-Real-IP $remote_addr;',
            '        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;',
            '        proxy_set_header X-Forwarded-Proto $scheme;',
        ]);
        if ($profile->websocket_enabled === 'y') {
            $lines[] = '        proxy_set_header Upgrade $http_upgrade;';
            $lines[] = '        proxy_set_header Connection "upgrade";';
        }
        $lines[] = '    }';
        $lines[] = '}';

        return implode("\n", $lines) . "\n";
    }

    private function renderPureNginx(
        WebDomain $domain,
        WebSiteProfile $profile,
        string $webRoot,
        string $fullchain,
        string $privkey,
    ): string {
        $lines = [
            'server {',
            '    listen 443 ssl;',
            '    listen [::]:443 ssl;',
        ];
        if ($profile->http2_enabled !== 'n') {
            $lines[] = '    http2 on;';
        }
        if ($profile->http3_quic_enabled === 'y') {
            $lines = array_merge($lines, $this->http3QuicDirectives());
        }
        $lines = array_merge($lines, [
            "    server_name {$domain->domain} www.{$domain->domain};",
            "    root {$webRoot};",
            '    index index.php index.html;',
            "    ssl_certificate {$fullchain};",
            "    ssl_certificate_key {$privkey};",
            '    ssl_protocols TLSv1.2 TLSv1.3;',
            '    location / { try_files $uri $uri/ /index.php?$query_string; }',
            '}',
        ]);

        return implode("\n", $lines) . "\n";
    }

    /**
     * Standard NGINX 1.25+ HTTP/3 QUIC directives (requires UDP 443 open in firewall).
     *
     * @return array<int, string>
     */
    private function http3QuicDirectives(): array
    {
        return [
            '    listen 443 quic;',
            '    listen [::]:443 quic;',
            '    http3 on;',
            '    quic_retry on;',
            '    ssl_early_data on;',
            "    add_header Alt-Svc 'h3=\":443\"; ma=86400' always;",
        ];
    }
}
