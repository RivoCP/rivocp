-- RivoCP Migration 0020: Service Template Overrides (conf-custom UI editor)
-- Idempotent for MariaDB 10.11+ / MySQL 8+

CREATE TABLE IF NOT EXISTS `rivo_service_template_overrides` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `template_name` VARCHAR(128) NOT NULL,
    `category` VARCHAR(32) NOT NULL DEFAULT 'web',
    `content` MEDIUMTEXT NOT NULL,
    `previous_content` MEDIUMTEXT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `last_error` TEXT NULL,
    `updated_by` VARCHAR(64) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rivo_tpl_server_name` (`server_id`, `template_name`),
    KEY `idx_rivo_tpl_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
