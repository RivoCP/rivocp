-- RivoCP 0023: Hosting Plans & Quotas, 1-Click Staging Clones, Recurring Backup Schedules & Selective Restore

CREATE TABLE IF NOT EXISTS `rivo_hosting_plans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(64) NOT NULL UNIQUE,
    `disk_quota_mb` INT UNSIGNED NOT NULL DEFAULT 5120,
    `traffic_quota_mb` INT UNSIGNED NOT NULL DEFAULT 102400,
    `max_web_domains` INT UNSIGNED NOT NULL DEFAULT 5,
    `max_databases` INT UNSIGNED NOT NULL DEFAULT 5,
    `max_mailboxes` INT UNSIGNED NOT NULL DEFAULT 10,
    `allow_web_terminal` ENUM('y','n') NOT NULL DEFAULT 'n',
    `allow_workers` ENUM('y','n') NOT NULL DEFAULT 'n',
    `allow_python` ENUM('y','n') NOT NULL DEFAULT 'n',
    `allow_nodejs` ENUM('y','n') NOT NULL DEFAULT 'y',
    `allow_cron` ENUM('y','n') NOT NULL DEFAULT 'y',
    `quota_warn_pct` TINYINT UNSIGNED NOT NULL DEFAULT 80,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `rivo_hosting_plans`
    (`name`, `slug`, `disk_quota_mb`, `traffic_quota_mb`, `max_web_domains`, `max_databases`, `max_mailboxes`, `allow_web_terminal`, `allow_workers`, `allow_python`, `allow_nodejs`, `allow_cron`, `quota_warn_pct`)
VALUES
    ('Starter', 'starter', 5120, 102400, 2, 2, 5, 'n', 'n', 'n', 'n', 'y', 80),
    ('Business', 'business', 25600, 512000, 10, 10, 25, 'y', 'y', 'y', 'y', 'y', 80),
    ('Agency', 'agency', 102400, 2048000, 50, 50, 100, 'y', 'y', 'y', 'y', 'y', 85);

CREATE TABLE IF NOT EXISTS `rivo_staging_clones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `source_domain_id` INT UNSIGNED NOT NULL,
    `source_domain` VARCHAR(255) NOT NULL,
    `staging_domain` VARCHAR(255) NOT NULL,
    `staging_docroot` VARCHAR(255) NOT NULL,
    `staging_db` VARCHAR(128) NULL,
    `noindex_enabled` ENUM('y','n') NOT NULL DEFAULT 'y',
    `basic_auth_enabled` ENUM('y','n') NOT NULL DEFAULT 'n',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `last_synced_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_staging_source` (`source_domain_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_backup_schedules` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `name` VARCHAR(120) NOT NULL,
    `scope` ENUM('all','website','mail') NOT NULL DEFAULT 'all',
    `target_domain` VARCHAR(255) NULL,
    `frequency` ENUM('daily','weekly','monthly') NOT NULL DEFAULT 'daily',
    `run_hour` TINYINT UNSIGNED NOT NULL DEFAULT 2,
    `retention_days` SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    `include_files` ENUM('y','n') NOT NULL DEFAULT 'y',
    `include_databases` ENUM('y','n') NOT NULL DEFAULT 'y',
    `include_mail` ENUM('y','n') NOT NULL DEFAULT 'y',
    `active` ENUM('y','n') NOT NULL DEFAULT 'y',
    `last_run_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
