-- RivoCP Modular Notifications & Central Backup Storage Targets
-- Idempotent fork migration

CREATE TABLE IF NOT EXISTS `rivo_notification_channels` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(128) NOT NULL,
    `driver` VARCHAR(32) NOT NULL DEFAULT 'webhook',
    `target_encrypted` TEXT NOT NULL,
    `events_json` TEXT NULL,
    `active` ENUM('n','y') NOT NULL DEFAULT 'y',
    `last_sent_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_notification_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `channel_id` BIGINT UNSIGNED NULL,
    `event_type` VARCHAR(64) NOT NULL,
    `severity` VARCHAR(16) NOT NULL DEFAULT 'warning',
    `subject` VARCHAR(255) NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'sent',
    `error_message` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_backup_targets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(128) NOT NULL,
    `driver` VARCHAR(32) NOT NULL DEFAULT 'local',
    `endpoint` VARCHAR(255) NOT NULL DEFAULT '',
    `bucket_or_path` VARCHAR(255) NOT NULL DEFAULT '/var/backup/rivocp',
    `region` VARCHAR(64) NOT NULL DEFAULT 'auto',
    `access_key_encrypted` TEXT NULL,
    `secret_key_encrypted` TEXT NULL,
    `retention_days` SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    `active` ENUM('n','y') NOT NULL DEFAULT 'y',
    `last_tested_at` TIMESTAMP NULL DEFAULT NULL,
    `last_test_status` VARCHAR(32) NOT NULL DEFAULT 'untested',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
