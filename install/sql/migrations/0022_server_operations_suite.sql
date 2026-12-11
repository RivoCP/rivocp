-- RivoCP 0022: Server Operations Suite (Background Workers, Python Apps, Website Hotlink & Rate-Limit Protection)

CREATE TABLE IF NOT EXISTS `rivo_background_workers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `web_domain_id` INT UNSIGNED NULL,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `system_user` VARCHAR(64) NOT NULL DEFAULT 'www-data',
    `working_dir` VARCHAR(255) NOT NULL DEFAULT '/var/www',
    `command` VARCHAR(512) NOT NULL,
    `numprocs` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `auto_restart` ENUM('y','n') NOT NULL DEFAULT 'y',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_rivo_worker_slug` (`server_id`, `slug`),
    KEY `idx_rivo_worker_domain` (`web_domain_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_python_apps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `web_domain_id` INT UNSIGNED NULL,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `domain` VARCHAR(255) NOT NULL DEFAULT '',
    `app_root` VARCHAR(255) NOT NULL DEFAULT '/var/www/python-apps',
    `system_user` VARCHAR(64) NOT NULL DEFAULT 'www-data',
    `python_version` VARCHAR(16) NOT NULL DEFAULT '3.12',
    `server_type` ENUM('gunicorn','uvicorn') NOT NULL DEFAULT 'gunicorn',
    `entrypoint` VARCHAR(160) NOT NULL DEFAULT 'app:app',
    `workers` TINYINT UNSIGNED NOT NULL DEFAULT 2,
    `internal_port` INT UNSIGNED NOT NULL DEFAULT 8200,
    `proxy_mode` ENUM('nginx','caddy','none') NOT NULL DEFAULT 'nginx',
    `ssl_enabled` ENUM('y','n') NOT NULL DEFAULT 'y',
    `env_vars_encrypted` TEXT NULL,
    `desired_state` ENUM('running','stopped') NOT NULL DEFAULT 'running',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_rivo_pyapp_slug` (`server_id`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `web_domain`
    ADD COLUMN IF NOT EXISTS `hotlink_protection` ENUM('n','y') NOT NULL DEFAULT 'n',
    ADD COLUMN IF NOT EXISTS `hotlink_allowed_domains` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `rate_limit_rps` INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `rate_limit_burst` INT UNSIGNED NOT NULL DEFAULT 0;
