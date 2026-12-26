-- RivoCP 0024: Web FastCGI Page-Cache, IP/Bot-Blocker, HTTP Basic Auth & Enterprise Mail Suite
-- (App Passwords, Temp Aliases, Rspamd Quarantine, IMAP Sync Jobs, Domain SMTP Relayhosts)

ALTER TABLE `web_domain`
    ADD COLUMN IF NOT EXISTS `fastcgi_cache` ENUM('y','n') NOT NULL DEFAULT 'n',
    ADD COLUMN IF NOT EXISTS `fastcgi_cache_ttl` INT UNSIGNED NOT NULL DEFAULT 60,
    ADD COLUMN IF NOT EXISTS `fastcgi_cache_exclude` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `block_bad_bots` ENUM('y','n') NOT NULL DEFAULT 'n',
    ADD COLUMN IF NOT EXISTS `blocked_ips` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `basic_auth_enabled` ENUM('y','n') NOT NULL DEFAULT 'n',
    ADD COLUMN IF NOT EXISTS `basic_auth_user` VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS `basic_auth_hash` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `basic_auth_path` VARCHAR(128) NOT NULL DEFAULT '/';

ALTER TABLE `mail_domain`
    ADD COLUMN IF NOT EXISTS `relayhost` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `relayhost_user` VARCHAR(191) NULL,
    ADD COLUMN IF NOT EXISTS `relayhost_pass_encrypted` TEXT NULL;

CREATE TABLE IF NOT EXISTS `rivo_mail_app_passwords` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `mail_domain_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `mailuser_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `email` VARCHAR(255) NOT NULL,
    `label` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `scopes` VARCHAR(120) NOT NULL DEFAULT 'imap,smtp,webmail',
    `active` ENUM('y','n') NOT NULL DEFAULT 'y',
    `last_used_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_app_pw_domain` (`mail_domain_id`),
    KEY `idx_app_pw_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `rivo_mail_app_passwords`
    ADD COLUMN IF NOT EXISTS `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `mail_domain_id` INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `email` VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS `rivo_mail_temp_aliases` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `mail_domain_id` INT UNSIGNED NOT NULL,
    `alias_email` VARCHAR(255) NOT NULL UNIQUE,
    `destination_email` VARCHAR(255) NOT NULL,
    `note` VARCHAR(191) NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `active` ENUM('y','n') NOT NULL DEFAULT 'y',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_temp_alias_domain` (`mail_domain_id`),
    KEY `idx_temp_alias_exp` (`expires_at`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_mail_sync_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `mail_domain_id` INT UNSIGNED NOT NULL,
    `target_email` VARCHAR(255) NOT NULL,
    `source_host` VARCHAR(255) NOT NULL,
    `source_port` SMALLINT UNSIGNED NOT NULL DEFAULT 993,
    `source_ssl` ENUM('ssl','tls','none') NOT NULL DEFAULT 'ssl',
    `source_user` VARCHAR(255) NOT NULL,
    `source_pass_encrypted` TEXT NOT NULL,
    `sync_interval` ENUM('once','hourly','daily') NOT NULL DEFAULT 'once',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `last_run_at` TIMESTAMP NULL,
    `last_log` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_mail_sync_domain` (`mail_domain_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_mail_quarantine` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
    `mail_domain_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `queue_id` VARCHAR(64) NULL,
    `sender` VARCHAR(255) NOT NULL,
    `recipient` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NULL,
    `score` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `reason` VARCHAR(255) NULL,
    `file_path` VARCHAR(255) NULL,
    `status` ENUM('quarantined','released','deleted') NOT NULL DEFAULT 'quarantined',
    `received_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_quarantine_domain` (`mail_domain_id`, `status`),
    KEY `idx_quarantine_rcpt` (`recipient`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
