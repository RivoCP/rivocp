-- RivoCP Modular Docker & Compose Enterprise Tables
-- Deployments & Rollback History, Container Cron Jobs, and Stack/Volume Backups
-- Idempotent fork migration

CREATE TABLE IF NOT EXISTS `rivo_docker_deployments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `stack_id` INT(11) UNSIGNED NOT NULL,
    `server_id` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `trigger_type` VARCHAR(32) NOT NULL DEFAULT 'manual',
    `triggered_by` VARCHAR(64) NOT NULL DEFAULT 'admin',
    `commit_sha` VARCHAR(64) NOT NULL DEFAULT '',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `compose_snapshot` LONGTEXT NULL,
    `log_output` LONGTEXT NULL,
    `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `finished_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_docker_deploy_stack` (`stack_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_docker_cron_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `stack_id` INT(11) UNSIGNED NOT NULL,
    `server_id` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `name` VARCHAR(128) NOT NULL,
    `service_name` VARCHAR(64) NOT NULL DEFAULT 'app',
    `schedule` VARCHAR(64) NOT NULL DEFAULT '0 3 * * *',
    `command` VARCHAR(512) NOT NULL,
    `active` ENUM('n','y') NOT NULL DEFAULT 'y',
    `last_run_at` TIMESTAMP NULL DEFAULT NULL,
    `last_status` VARCHAR(32) NOT NULL DEFAULT 'never',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_docker_cron_stack` (`stack_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_docker_backups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `stack_id` INT(11) UNSIGNED NOT NULL,
    `server_id` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `storage_target` VARCHAR(32) NOT NULL DEFAULT 'local',
    `s3_bucket` VARCHAR(255) NOT NULL DEFAULT '',
    `s3_endpoint` VARCHAR(255) NOT NULL DEFAULT '',
    `schedule` VARCHAR(64) NOT NULL DEFAULT 'manual',
    `include_volumes` TINYINT(1) NOT NULL DEFAULT 1,
    `archive_path` VARCHAR(512) NOT NULL DEFAULT '',
    `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_docker_backup_stack` (`stack_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
