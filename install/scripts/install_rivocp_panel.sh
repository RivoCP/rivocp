#!/usr/bin/env bash
# ==============================================================================
# RivoCP (Laravel 13 + Filament 5) Panel Installer / Updater
# Deploys panel/ to /usr/local/ispconfig/panel and configures Apache2 or NGINX
# on port 8090 alongside the legacy :8080 interface.
# ==============================================================================
set -euo pipefail

SRC_DIR="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)/panel}"
DEST_DIR="${RIVOCP_PANEL_DIR:-/usr/local/ispconfig/panel}"
PORT="${RIVOCP_PANEL_PORT:-8090}"
ISPC_CONF="/usr/local/ispconfig/interface/lib/config.inc.php"

if [[ ! -f "${SRC_DIR}/artisan" ]]; then
    echo "ERROR: RivoCP panel source not found at ${SRC_DIR}" >&2
    exit 1
fi

echo "[RivoCP] Syncing panel files to ${DEST_DIR} ..."
mkdir -p "${DEST_DIR}"
rsync -a --delete \
    --exclude='.env' \
    --exclude='storage/logs/*.log' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/cache/data/*' \
    --exclude='vendor/' \
    --exclude='node_modules/' \
    "${SRC_DIR}/" "${DEST_DIR}/"

# Generate .env from ISPConfig config.inc.php if missing
if [[ ! -f "${DEST_DIR}/.env" ]]; then
    echo "[RivoCP] Generating ${DEST_DIR}/.env from ${ISPC_CONF} ..."
    php -r '
        $conf = [];
        if (is_file($argv[1])) { require $argv[1]; }
        $dbHost = $conf["db_host"] ?? "127.0.0.1";
        $dbPort = $conf["db_port"] ?? 3306;
        $dbName = $conf["db_database"] ?? "dbispconfig";
        $dbUser = $conf["db_user"] ?? "ispconfig";
        $dbPass = $conf["db_password"] ?? "";
        $key = "base64:" . base64_encode(random_bytes(32));
        $env = <<<ENV
APP_NAME=RivoCP
APP_ENV=production
APP_KEY={$key}
APP_DEBUG=false
APP_URL=http://localhost:{$argv[3]}

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST={$dbHost}
DB_PORT={$dbPort}
DB_DATABASE={$dbName}
DB_USERNAME={$dbUser}
DB_PASSWORD="{$dbPass}"

SESSION_DRIVER=file
SESSION_LIFETIME=120
CACHE_STORE=file
QUEUE_CONNECTION=sync
ENV;
        file_put_contents($argv[2], $env . "\n");
    ' "${ISPC_CONF}" "${DEST_DIR}/.env" "${PORT}"
    chmod 600 "${DEST_DIR}/.env"
fi

# Install PHP dependencies if composer is available
if command -v composer >/dev/null 2>&1; then
    echo "[RivoCP] Installing production Composer dependencies ..."
    (cd "${DEST_DIR}" && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --quiet)
fi

# Ensure writable storage & cache directories
mkdir -p "${DEST_DIR}/storage/framework/"{cache,sessions,views} "${DEST_DIR}/storage/logs" "${DEST_DIR}/bootstrap/cache"
if id ispconfig >/dev/null 2>&1; then
    chown -R ispconfig:ispconfig "${DEST_DIR}"
elif id www-data >/dev/null 2>&1; then
    chown -R www-data:www-data "${DEST_DIR}"
fi
chmod -R 775 "${DEST_DIR}/storage" "${DEST_DIR}/bootstrap/cache"

# Optimize Laravel caches if vendor is installed
if [[ -f "${DEST_DIR}/vendor/autoload.php" ]]; then
    (cd "${DEST_DIR}" && php artisan config:cache && php artisan route:cache && php artisan view:cache) || true
fi

# Configure Apache2 vhost if Apache2 is installed
if [[ -d /etc/apache2/sites-available ]]; then
    echo "[RivoCP] Configuring Apache2 vhost on port ${PORT} ..."
    cat > /etc/apache2/sites-available/000-rivocp.vhost <<EOF
Listen ${PORT}
<VirtualHost *:${PORT}>
    ServerAdmin webmaster@localhost
    DocumentRoot ${DEST_DIR}/public

    <Directory ${DEST_DIR}/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/rivocp-error.log
    CustomLog \${APACHE_LOG_DIR}/rivocp-access.log combined
</VirtualHost>
EOF
    a2enmod rewrite >/dev/null 2>&1 || true
    a2ensite 000-rivocp.vhost >/dev/null 2>&1 || true
    systemctl reload apache2 2>/dev/null || service apache2 reload 2>/dev/null || true
fi

echo "[RivoCP] Panel installed successfully at ${DEST_DIR} (port ${PORT})."
