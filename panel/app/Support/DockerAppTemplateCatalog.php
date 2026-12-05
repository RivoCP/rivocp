<?php

namespace App\Support;

final class DockerAppTemplateCatalog
{
    /**
     * Curated 1-click Docker Compose templates (all bound strictly to 127.0.0.1 for NGINX/Traefik reverse proxy).
     *
     * @return array<string, array{label: string, stack_name: string, port: int, memory: string, env: string, compose: string}>
     */
    public static function templates(): array
    {
        return [
            'keycloak' => [
                'label' => 'Keycloak (SSO / Identity & Access Management)',
                'stack_name' => 'keycloak',
                'port' => 8085,
                'memory' => '1024m',
                'env' => "KC_BOOTSTRAP_ADMIN_USERNAME=admin\nKC_BOOTSTRAP_ADMIN_PASSWORD=CHANGE_ME_STRONG_PASSWORD\nKC_PROXY_HEADERS=xforwarded\nKC_HTTP_ENABLED=true\n",
                'compose' => "services:\n  keycloak:\n    image: quay.io/keycloak/keycloak:latest\n    command: start\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:8085:8080\"\n    volumes:\n      - keycloak_data:/opt/keycloak/data\n\nvolumes:\n  keycloak_data:\n",
            ],
            'uptime-kuma' => [
                'label' => 'Uptime Kuma (Status Page & Uptime Monitor)',
                'stack_name' => 'uptime-kuma',
                'port' => 3001,
                'memory' => '512m',
                'env' => "TZ=Europe/Berlin\n",
                'compose' => "services:\n  uptime-kuma:\n    image: louislam/uptime-kuma:1\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:3001:3001\"\n    volumes:\n      - uptime_kuma_data:/app/data\n\nvolumes:\n  uptime_kuma_data:\n",
            ],
            'vaultwarden' => [
                'label' => 'Vaultwarden (Self-Hosted Password Manager)',
                'stack_name' => 'vaultwarden',
                'port' => 8086,
                'memory' => '256m',
                'env' => "SIGNUPS_ALLOWED=false\nWEBSOCKET_ENABLED=true\n",
                'compose' => "services:\n  vaultwarden:\n    image: vaultwarden/server:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:8086:80\"\n    volumes:\n      - vw_data:/data\n\nvolumes:\n  vw_data:\n",
            ],
            'n8n' => [
                'label' => 'n8n (Workflow Automation)',
                'stack_name' => 'n8n',
                'port' => 5678,
                'memory' => '1024m',
                'env' => "GENERIC_TIMEZONE=Europe/Berlin\nN8N_SECURE_COOKIE=true\n",
                'compose' => "services:\n  n8n:\n    image: n8nio/n8n:latest\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:5678:5678\"\n    volumes:\n      - n8n_data:/home/node/.n8n\n\nvolumes:\n  n8n_data:\n",
            ],
            'wordpress' => [
                'label' => 'WordPress + MariaDB 11.8 LTS',
                'stack_name' => 'wordpress',
                'port' => 8087,
                'memory' => '1024m',
                'env' => "WORDPRESS_DB_NAME=wordpress\nWORDPRESS_DB_USER=wp_user\nWORDPRESS_DB_PASSWORD=CHANGE_ME_WP_PASS\nMARIADB_ROOT_PASSWORD=CHANGE_ME_ROOT_PASS\n",
                'compose' => "services:\n  db:\n    image: mariadb:11.8\n    restart: unless-stopped\n    environment:\n      MARIADB_DATABASE: \${WORDPRESS_DB_NAME}\n      MARIADB_USER: \${WORDPRESS_DB_USER}\n      MARIADB_PASSWORD: \${WORDPRESS_DB_PASSWORD}\n      MARIADB_ROOT_PASSWORD: \${MARIADB_ROOT_PASSWORD}\n    volumes:\n      - wp_db:/var/lib/mysql\n  wordpress:\n    image: wordpress:latest\n    restart: unless-stopped\n    depends_on:\n      - db\n    environment:\n      WORDPRESS_DB_HOST: db:3306\n      WORDPRESS_DB_NAME: \${WORDPRESS_DB_NAME}\n      WORDPRESS_DB_USER: \${WORDPRESS_DB_USER}\n      WORDPRESS_DB_PASSWORD: \${WORDPRESS_DB_PASSWORD}\n    ports:\n      - \"127.0.0.1:8087:80\"\n    volumes:\n      - wp_html:/var/www/html\n\nvolumes:\n  wp_db:\n  wp_html:\n",
            ],
            'nextcloud' => [
                'label' => 'Nextcloud (Private Cloud & Files)',
                'stack_name' => 'nextcloud',
                'port' => 8088,
                'memory' => '1024m',
                'env' => "TZ=Europe/Berlin\n",
                'compose' => "services:\n  nextcloud:\n    image: nextcloud:stable\n    restart: unless-stopped\n    env_file: .env\n    ports:\n      - \"127.0.0.1:8088:80\"\n    volumes:\n      - nextcloud_data:/var/www/html\n\nvolumes:\n  nextcloud_data:\n",
            ],
        ];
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
