-- RivoCP Mail Enterprise Extensions: GoBD Mail Archiving & DMARC RUA Report Analytics
-- Idempotent fork migration (safe to run repeatedly)

CREATE TABLE IF NOT EXISTS `rivo_mail_archive_policies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sys_userid` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `sys_groupid` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `server_id` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `domain_id` INT(11) UNSIGNED NOT NULL,
    `domain` VARCHAR(255) NOT NULL,
    `active` ENUM('n','y') NOT NULL DEFAULT 'n',
    `mode` VARCHAR(32) NOT NULL DEFAULT 'readonly_mailbox',
    `direction` VARCHAR(16) NOT NULL DEFAULT 'both',
    `target_address` VARCHAR(255) NOT NULL DEFAULT '',
    `retention_years` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `worm_readonly` TINYINT(1) NOT NULL DEFAULT 1,
    `sha256_seal` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rivo_mail_archive_domain` (`domain_id`),
    KEY `idx_rivo_mail_archive_server` (`server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_dmarc_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sys_userid` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `sys_groupid` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `domain` VARCHAR(255) NOT NULL,
    `org_name` VARCHAR(255) NOT NULL DEFAULT '',
    `report_id` VARCHAR(255) NOT NULL DEFAULT '',
    `date_begin` TIMESTAMP NULL DEFAULT NULL,
    `date_end` TIMESTAMP NULL DEFAULT NULL,
    `total_messages` INT UNSIGNED NOT NULL DEFAULT 0,
    `spf_passed` INT UNSIGNED NOT NULL DEFAULT 0,
    `dkim_passed` INT UNSIGNED NOT NULL DEFAULT 0,
    `dmarc_failed` INT UNSIGNED NOT NULL DEFAULT 0,
    `sources_json` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rivo_dmarc_domain` (`domain`, `date_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
