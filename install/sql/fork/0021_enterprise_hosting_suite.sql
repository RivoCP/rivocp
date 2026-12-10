-- RivoCP Migration 0021: Enterprise Hosting Suite
-- (VHost Profiles, 1-Click App Installer, Outbound Mail Rate Limits, Restic/Rclone Backups, Migration Converter)
-- Idempotent for MariaDB 10.11+ / MySQL 8+

ALTER TABLE `web_domain`
    ADD COLUMN IF NOT EXISTS `vhost_profile` VARCHAR(64) NOT NULL DEFAULT 'default' AFTER `caddy_directives`;

ALTER TABLE `mail_domain`
    ADD COLUMN IF NOT EXISTS `outbound_rate_limit_per_hour` INT UNSIGNED NOT NULL DEFAULT 500 AFTER `active`;

ALTER TABLE `mail_user`
    ADD COLUMN IF NOT EXISTS `outbound_rate_limit_per_hour` INT UNSIGNED NOT NULL DEFAULT 100 AFTER `quota`;

CREATE TABLE IF NOT EXISTS `rivo_app_installations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `web_domain_id` INT UNSIGNED NOT NULL,
    `domain` VARCHAR(255) NOT NULL,
    `app_slug` VARCHAR(64) NOT NULL,
    `app_name` VARCHAR(128) NOT NULL,
    `app_version` VARCHAR(32) NOT NULL DEFAULT 'latest',
    `install_path` VARCHAR(255) NOT NULL DEFAULT '/web',
    `database_name` VARCHAR(128) NULL,
    `admin_email` VARCHAR(255) NULL,
    `admin_url` VARCHAR(255) NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `last_output` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rivo_apps_domain` (`web_domain_id`),
    KEY `idx_rivo_apps_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_migration_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `source_format` VARCHAR(64) NOT NULL DEFAULT 'generic_archive',
    `source_path` VARCHAR(512) NOT NULL,
    `dry_run` TINYINT(1) NOT NULL DEFAULT 1,
    `import_web` TINYINT(1) NOT NULL DEFAULT 1,
    `import_db` TINYINT(1) NOT NULL DEFAULT 1,
    `import_mail` TINYINT(1) NOT NULL DEFAULT 1,
    `import_dns` TINYINT(1) NOT NULL DEFAULT 1,
    `plan_json` LONGTEXT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `summary` TEXT NULL,
    `created_by` VARCHAR(64) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rivo_mig_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
