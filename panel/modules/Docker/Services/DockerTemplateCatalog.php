<?php

namespace RivoCP\Docker\Services;

use App\Models\DockerStack;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Curated 1-click Docker Compose templates with:
 * - Cryptographically random secrets/passwords generated on selection (never static CHANGE_ME placeholders)
 * - Automatic conflict-free port assignment avoiding RivoCP system ports (8080, 8085, 8090, 8091)
 * - Strict 127.0.0.1 loopback port bindings for safe NGINX / Traefik reverse proxying
 */
final class DockerTemplateCatalog
{
    public const REGISTRY_URL = 'https://raw.githubusercontent.com/RivoCP/registry/main/docker-templates.json';

    private const CACHE_KEY = 'rivocp.docker.templates.v1';

    /** @var array<int, int> */
    private const RESERVED_SYSTEM_PORTS = [22, 25, 53, 80, 443, 465, 587, 993, 995, 3306, 6379, 8080, 8081, 8082, 8085, 8088, 8090, 8091, 11334];

    /**
     * @return array<string, array{
     *   category: string,
     *   label: string,
     *   stack_name: string,
     *   port: int,
     *   memory: string,
     *   env: string,
     *   compose: string
     * }>
     */
    public static function templates(): array
    {
        try {
            if (! app()->runningUnitTests()) {
                $remote = Cache::remember(self::CACHE_KEY, now()->addHours(6), static function (): ?array {
                    $resp = Http::timeout(4)->acceptJson()->get(self::REGISTRY_URL);
                    if (! $resp->successful()) {
                        return null;
                    }
                    $json = $resp->json();
                    if (! is_array($json) || ! is_array($json['templates'] ?? null)) {
                        return null;
                    }
                    $valid = [];
                    foreach ($json['templates'] as $key => $tpl) {
                        if (! is_string($key) || ! is_array($tpl) || empty($tpl['compose']) || empty($tpl['label'])) {
                            continue;
                        }
                        $valid[$key] = [
                            'category' => (string) ($tpl['category'] ?? 'Apps'),
                            'label' => (string) $tpl['label'],
                            'stack_name' => (string) ($tpl['stack_name'] ?? $key),
                            'port' => (int) ($tpl['port'] ?? 8120),
                            'memory' => (string) ($tpl['memory'] ?? '512m'),
                            'env' => (string) ($tpl['env'] ?? ''),
                            'compose' => (string) $tpl['compose'],
                        ];
                    }

                    return $valid !== [] ? $valid : null;
                });
                if (is_array($remote) && $remote !== []) {
                    return array_merge(self::defaultTemplates(), $remote);
                }
            }
        } catch (\Throwable) {
            // Fall through to built-in defaults
        }

        return self::defaultTemplates();
    }

    /**
     * SSRF-safe import of an official docker-compose.yml / compose.yaml from an HTTPS URL
     * (automatically normalizes GitHub blob URLs to raw.githubusercontent.com).
     *
     * @return array{ok: bool, yaml?: string, error?: string}
     */
    public static function importComposeFromUrl(string $url): array
    {
        $url = trim($url);
        if ($url === '' || ! str_starts_with(strtolower($url), 'https://')) {
            return ['ok' => false, 'error' => 'Nur HTTPS-URLs sind für den Compose-Import zulässig.'];
        }

        // Normalize GitHub blob URLs to raw.githubusercontent.com
        if (preg_match('#^https://github\.com/([A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+)/blob/(.+)$#', $url, $m)) {
            $url = 'https://raw.githubusercontent.com/'.$m[1].'/'.$m[2];
        }

        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '' || in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'error' => 'Ungültiger oder interner Hostname.'];
        }

        $ips = @gethostbynamel($host) ?: [];
        if ($ips === []) {
            return ['ok' => false, 'error' => "Hostname '{$host}' konnte nicht aufgelöst werden."];
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return ['ok' => false, 'error' => 'Import aus privaten/internen Netzwerken ist aus Sicherheitsgründen blockiert (SSRF-Schutz).'];
            }
        }

        try {
            $resp = Http::timeout(8)->withHeaders(['User-Agent' => 'RivoCP-Compose-Importer/0.1'])->get($url);
            if (! $resp->successful()) {
                return ['ok' => false, 'error' => 'HTTP-Fehler '.$resp->status().' beim Laden der URL.'];
            }
            $body = (string) $resp->body();
            if (strlen($body) > 262144) {
                return ['ok' => false, 'error' => 'Die Compose-Datei überschreitet das Limit von 256 KB.'];
            }
            if (! preg_match('/^\s*services\s*:/m', $body)) {
                return ['ok' => false, 'error' => 'Die geladene Datei enthält keinen gültigen "services:"-Block.'];
            }

            return ['ok' => true, 'yaml' => $body];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
        }
    }

    /**
     * @return array<string, array{
     *   category: string,
     *   label: string,
     *   stack_name: string,
     *   port: int,
     *   memory: string,
     *   env: string,
     *   compose: string
     * }>
     */
    public static function defaultTemplates(): array
    {
        return [
            'uptime-kuma' => [
                'category' => 'Monitoring',
                'label' => 'Uptime Kuma — Status Page & Uptime Monitor',
                'stack_name' => 'uptime-kuma',
                'port' => 3001,
                'memory' => '512m',
                'env' => "TZ=Europe/Berlin\n",
                'compose' => "services:\n  uptime-kuma:\n    image: louislam/uptime-kuma:1\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:3001\"\n    volumes:\n      - uptime_kuma_data:/app/data\n\nvolumes:\n  uptime_kuma_data:\n",
            ],
            'vaultwarden' => [
                'category' => 'Security',
                'label' => 'Vaultwarden — Self-Hosted Password Manager',
                'stack_name' => 'vaultwarden',
                'port' => 8120,
                'memory' => '256m',
                'env' => "SIGNUPS_ALLOWED=false\nWEBSOCKET_ENABLED=true\nADMIN_TOKEN={{SECRET_32}}\n",
                'compose' => "services:\n  vaultwarden:\n    image: vaultwarden/server:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:80\"\n    volumes:\n      - vw_data:/data\n\nvolumes:\n  vw_data:\n",
            ],
            'n8n' => [
                'category' => 'Automation',
                'label' => 'n8n — Workflow Automation & AI Agents',
                'stack_name' => 'n8n',
                'port' => 5678,
                'memory' => '1024m',
                'env' => "GENERIC_TIMEZONE=Europe/Berlin\nN8N_SECURE_COOKIE=true\nN8N_ENCRYPTION_KEY={{SECRET_32}}\n",
                'compose' => "services:\n  n8n:\n    image: n8nio/n8n:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:5678\"\n    volumes:\n      - n8n_data:/home/node/.n8n\n\nvolumes:\n  n8n_data:\n",
            ],
            'wordpress' => [
                'category' => 'CMS',
                'label' => 'WordPress + MariaDB 11.8 LTS',
                'stack_name' => 'wordpress',
                'port' => 8121,
                'memory' => '1024m',
                'env' => "WORDPRESS_DB_NAME=wordpress\nWORDPRESS_DB_USER=wp_user\nWORDPRESS_DB_PASSWORD={{SECRET_24}}\nMARIADB_ROOT_PASSWORD={{SECRET_24_B}}\n",
                'compose' => "services:\n  db:\n    image: mariadb:11.8\n    restart: unless-stopped\n    environment:\n      MARIADB_DATABASE: \${WORDPRESS_DB_NAME}\n      MARIADB_USER: \${WORDPRESS_DB_USER}\n      MARIADB_PASSWORD: \${WORDPRESS_DB_PASSWORD}\n      MARIADB_ROOT_PASSWORD: \${MARIADB_ROOT_PASSWORD}\n    volumes:\n      - wp_db:/var/lib/mysql\n  wordpress:\n    image: wordpress:latest\n    restart: unless-stopped\n    depends_on:\n      - db\n    environment:\n      WORDPRESS_DB_HOST: db:3306\n      WORDPRESS_DB_NAME: \${WORDPRESS_DB_NAME}\n      WORDPRESS_DB_USER: \${WORDPRESS_DB_USER}\n      WORDPRESS_DB_PASSWORD: \${WORDPRESS_DB_PASSWORD}\n    ports:\n      - \"127.0.0.1:{{PORT}}:80\"\n    volumes:\n      - wp_html:/var/www/html\n\nvolumes:\n  wp_db:\n  wp_html:\n",
            ],
            'nextcloud' => [
                'category' => 'Productivity',
                'label' => 'Nextcloud — Private Cloud & Files',
                'stack_name' => 'nextcloud',
                'port' => 8122,
                'memory' => '1024m',
                'env' => "TZ=Europe/Berlin\n",
                'compose' => "services:\n  nextcloud:\n    image: nextcloud:stable\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:80\"\n    volumes:\n      - nextcloud_data:/var/www/html\n\nvolumes:\n  nextcloud_data:\n",
            ],
            'keycloak' => [
                'category' => 'Security',
                'label' => 'Keycloak — SSO / Identity & Access Management',
                'stack_name' => 'keycloak',
                'port' => 8123,
                'memory' => '1024m',
                'env' => "KC_BOOTSTRAP_ADMIN_USERNAME=admin\nKC_BOOTSTRAP_ADMIN_PASSWORD={{SECRET_24}}\nKC_PROXY_HEADERS=xforwarded\nKC_HTTP_ENABLED=true\n",
                'compose' => "services:\n  keycloak:\n    image: quay.io/keycloak/keycloak:latest\n    command: start\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:8080\"\n    volumes:\n      - keycloak_data:/opt/keycloak/data\n\nvolumes:\n  keycloak_data:\n",
            ],
            'gitea' => [
                'category' => 'Developer',
                'label' => 'Gitea — Lightweight Self-Hosted Git Service',
                'stack_name' => 'gitea',
                'port' => 3005,
                'memory' => '512m',
                'env' => "USER_UID=1000\nUSER_GID=1000\n",
                'compose' => "services:\n  gitea:\n    image: gitea/gitea:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:3000\"\n    volumes:\n      - gitea_data:/data\n\nvolumes:\n  gitea_data:\n",
            ],
            'paperless-ngx' => [
                'category' => 'Productivity',
                'label' => 'Paperless-ngx — Document Management & OCR',
                'stack_name' => 'paperless',
                'port' => 8124,
                'memory' => '1536m',
                'env' => "PAPERLESS_SECRET_KEY={{SECRET_32}}\nPAPERLESS_OCR_LANGUAGE=deu+eng\nPAPERLESS_TIME_ZONE=Europe/Berlin\n",
                'compose' => "services:\n  broker:\n    image: redis:8-alpine\n    restart: unless-stopped\n  webserver:\n    image: ghcr.io/paperless-ngx/paperless-ngx:latest\n    restart: unless-stopped\n    depends_on:\n      - broker\n    env_file: .env\n    environment:\n      PAPERLESS_REDIS: redis://broker:6379\n    ports:\n      - \"127.0.0.1:{{PORT}}:8000\"\n    volumes:\n      - paperless_data:/usr/src/paperless/data\n      - paperless_media:/usr/src/paperless/media\n\nvolumes:\n  paperless_data:\n  paperless_media:\n",
            ],
            'umami' => [
                'category' => 'Monitoring',
                'label' => 'Umami — Privacy-First DSGVO Web Analytics',
                'stack_name' => 'umami',
                'port' => 3006,
                'memory' => '512m',
                'env' => "APP_SECRET={{SECRET_32}}\nPOSTGRES_PASSWORD={{SECRET_24}}\n",
                'compose' => "services:\n  db:\n    image: postgres:17-alpine\n    restart: unless-stopped\n    environment:\n      POSTGRES_DB: umami\n      POSTGRES_USER: umami\n      POSTGRES_PASSWORD: \${POSTGRES_PASSWORD}\n    volumes:\n      - umami_db:/var/lib/postgresql/data\n  umami:\n    image: ghcr.io/umami-software/umami:postgresql-latest\n    restart: unless-stopped\n    depends_on:\n      - db\n    environment:\n      DATABASE_URL: postgresql://umami:\${POSTGRES_PASSWORD}@db:5432/umami\n      APP_SECRET: \${APP_SECRET}\n    ports:\n      - \"127.0.0.1:{{PORT}}:3000\"\n\nvolumes:\n  umami_db:\n",
            ],
            'ghost' => [
                'category' => 'CMS',
                'label' => 'Ghost — Modern Publishing & Newsletter CMS',
                'stack_name' => 'ghost',
                'port' => 2368,
                'memory' => '512m',
                'env' => "NODE_ENV=production\n",
                'compose' => "services:\n  ghost:\n    image: ghost:5-alpine\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:2368\"\n    volumes:\n      - ghost_content:/var/lib/ghost/content\n\nvolumes:\n  ghost_content:\n",
            ],
            'grafana' => [
                'category' => 'Monitoring',
                'label' => 'Grafana — Dashboards & Observability',
                'stack_name' => 'grafana',
                'port' => 3008,
                'memory' => '512m',
                'env' => "GF_SECURITY_ADMIN_USER=admin\nGF_SECURITY_ADMIN_PASSWORD={{SECRET_24}}\n",
                'compose' => "services:\n  grafana:\n    image: grafana/grafana-oss:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:3000\"\n    volumes:\n      - grafana_data:/var/lib/grafana\n\nvolumes:\n  grafana_data:\n",
            ],
            'pocketbase' => [
                'category' => 'Developer',
                'label' => 'PocketBase — Realtime SQLite Backend & Auth',
                'stack_name' => 'pocketbase',
                'port' => 8125,
                'memory' => '256m',
                'env' => "TZ=Europe/Berlin\n",
                'compose' => "services:\n  pocketbase:\n    image: ghcr.io/muchobien/pocketbase:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:8090\"\n    volumes:\n      - pb_data:/pb_data\n\nvolumes:\n  pb_data:\n",
            ],
            'immich' => [
                'category' => 'Productivity',
                'label' => 'Immich — Self-Hosted Photo & Video Backup',
                'stack_name' => 'immich',
                'port' => 2283,
                'memory' => '2048m',
                'env' => "DB_PASSWORD={{SECRET_24}}\nTZ=Europe/Berlin\n",
                'compose' => "services:\n  redis:\n    image: redis:8-alpine\n    restart: unless-stopped\n  database:\n    image: ghcr.io/immich-app/postgres:14-vectorchord0.3.0-pgvectors0.2.0\n    restart: unless-stopped\n    environment:\n      POSTGRES_PASSWORD: \${DB_PASSWORD}\n      POSTGRES_USER: postgres\n      POSTGRES_DB: immich\n    volumes:\n      - immich_pg:/var/lib/postgresql/data\n  immich-server:\n    image: ghcr.io/immich-app/immich-server:release\n    restart: unless-stopped\n    depends_on:\n      - redis\n      - database\n    environment:\n      DB_HOSTNAME: database\n      DB_USERNAME: postgres\n      DB_PASSWORD: \${DB_PASSWORD}\n      DB_DATABASE_NAME: immich\n      REDIS_HOSTNAME: redis\n    ports:\n      - \"127.0.0.1:{{PORT}}:2283\"\n    volumes:\n      - immich_upload:/usr/src/app/upload\n\nvolumes:\n  immich_pg:\n  immich_upload:\n",
            ],
            'minio' => [
                'category' => 'Developer',
                'label' => 'MinIO — S3-Compatible Object Storage',
                'stack_name' => 'minio',
                'port' => 9001,
                'memory' => '512m',
                'env' => "MINIO_ROOT_USER=rivocp_admin\nMINIO_ROOT_PASSWORD={{SECRET_24}}\n",
                'compose' => "services:\n  minio:\n    image: minio/minio:latest\n    command: server /data --console-address \":9001\"\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:{{PORT}}:9001\"\n    volumes:\n      - minio_data:/data\n\nvolumes:\n  minio_data:\n",
            ],
        ];
    }

    /**
     * Resolve a template with fresh cryptographic secrets and a conflict-free port.
     *
     * @return ?array{category: string, label: string, stack_name: string, port: int, memory: string, env: string, compose: string}
     */
    public static function instantiate(string $key): ?array
    {
        $tpl = self::templates()[$key] ?? null;
        if (! is_array($tpl)) {
            return null;
        }

        $port = self::allocateFreePort((int) $tpl['port']);
        $replacements = [
            '{{PORT}}' => (string) $port,
            '{{SECRET_24}}' => bin2hex(random_bytes(12)),
            '{{SECRET_24_B}}' => bin2hex(random_bytes(12)),
            '{{SECRET_32}}' => bin2hex(random_bytes(16)),
        ];

        $tpl['port'] = $port;
        $tpl['env'] = strtr($tpl['env'], $replacements);
        $tpl['compose'] = strtr($tpl['compose'], $replacements);

        return $tpl;
    }

    public static function allocateFreePort(int $preferred): int
    {
        $used = self::RESERVED_SYSTEM_PORTS;

        try {
            if (Schema::hasTable('rivo_docker_stacks')) {
                $stackPorts = DockerStack::query()->pluck('internal_port')->map(fn ($p) => (int) $p)->all();
                $used = array_merge($used, $stackPorts);
            }
        } catch (\Throwable) {
            // Fall through when DB table is absent during unit testing
        }

        $port = max(1024, $preferred);
        while (in_array($port, $used, true) && $port < 65000) {
            $port++;
        }

        return $port;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function groupedOptions(): array
    {
        $grouped = [];
        foreach (self::templates() as $key => $tpl) {
            $grouped[$tpl['category']][$key] = $tpl['label'];
        }

        return $grouped;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::templates())
            ->mapWithKeys(fn (array $t, string $k): array => [$k => $t['label']])
            ->all();
    }
}
