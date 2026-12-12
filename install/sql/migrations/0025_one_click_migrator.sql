-- RivoCP 0025: 1-Click Universal Migrator (Open-Source Panels, aaPanel Web/Mail, Mailcow & Stalwart)

ALTER TABLE `rivo_migration_jobs`
    ADD COLUMN IF NOT EXISTS `connection_mode` ENUM('remote_ssh','api','local_path') NOT NULL DEFAULT 'remote_ssh' AFTER `source_format`,
    ADD COLUMN IF NOT EXISTS `source_host` VARCHAR(255) NULL AFTER `source_path`,
    ADD COLUMN IF NOT EXISTS `source_port` SMALLINT UNSIGNED NOT NULL DEFAULT 22 AFTER `source_host`,
    ADD COLUMN IF NOT EXISTS `source_user` VARCHAR(128) NULL AFTER `source_port`,
    ADD COLUMN IF NOT EXISTS `source_auth_type` ENUM('password','ssh_key','api_token','none') NOT NULL DEFAULT 'password' AFTER `source_user`,
    ADD COLUMN IF NOT EXISTS `source_secret_encrypted` TEXT NULL AFTER `source_auth_type`,
    ADD COLUMN IF NOT EXISTS `source_api_url` VARCHAR(255) NULL AFTER `source_secret_encrypted`,
    ADD COLUMN IF NOT EXISTS `import_ssl_dkim` TINYINT(1) NOT NULL DEFAULT 1 AFTER `import_dns`,
    ADD COLUMN IF NOT EXISTS `detected_panel` VARCHAR(64) NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `detected_panel`,
    ADD COLUMN IF NOT EXISTS `log_output` MEDIUMTEXT NULL AFTER `summary`;
