-- RivoCP Fork Migration 0010: Extension Store, phpMyAdmin Module & FileGator v8 File Manager Module
-- Idempotent & collision-free with upstream upd_XXXX.sql migrations.

CREATE TABLE IF NOT EXISTS `rivo_installed_extensions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `extension_id` VARCHAR(64) NOT NULL,
  `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` VARCHAR(24) NOT NULL DEFAULT 'installed',
  `version` VARCHAR(32) NOT NULL DEFAULT '1.0.0',
  `config_json` TEXT NULL,
  `installed_by` INT UNSIGNED NULL,
  `installed_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_ext_server` (`extension_id`, `server_id`),
  KEY `idx_rivo_ext_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_phpmyadmin_instances` (
  `instance_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(128) NOT NULL,
  `public_url` VARCHAR(255) NOT NULL,
  `install_path` VARCHAR(255) NOT NULL DEFAULT '/usr/share/phpmyadmin',
  `db_host` VARCHAR(191) NOT NULL DEFAULT '127.0.0.1',
  `db_port` SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
  `auth_type` VARCHAR(16) NOT NULL DEFAULT 'signon',
  `sso_enabled` ENUM('y','n') NOT NULL DEFAULT 'y',
  `sso_token_ttl` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `sso_endpoint_path` VARCHAR(128) NOT NULL DEFAULT '/rivocp-signon.php',
  `blowfish_secret_encrypted` TEXT NULL,
  `sso_secret_encrypted` TEXT NULL,
  `allow_root_login` ENUM('y','n') NOT NULL DEFAULT 'n',
  `allow_no_password` ENUM('y','n') NOT NULL DEFAULT 'n',
  `force_ssl` ENUM('y','n') NOT NULL DEFAULT 'y',
  `hide_system_databases` ENUM('y','n') NOT NULL DEFAULT 'y',
  `ip_allowlist` TEXT NULL,
  `max_upload_mb` SMALLINT UNSIGNED NOT NULL DEFAULT 128,
  `session_timeout_seconds` INT UNSIGNED NOT NULL DEFAULT 1440,
  `active` ENUM('y','n') NOT NULL DEFAULT 'y',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`instance_id`),
  KEY `idx_rivo_pma_server` (`server_id`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_phpmyadmin_sso_tokens` (
  `token_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` INT UNSIGNED NOT NULL,
  `database_id` INT UNSIGNED NOT NULL,
  `database_name` VARCHAR(128) NOT NULL,
  `db_username` VARCHAR(128) NOT NULL DEFAULT '',
  `rivo_user_id` INT UNSIGNED NOT NULL,
  `sys_groupid` INT UNSIGNED NOT NULL DEFAULT 0,
  `token_hash` CHAR(64) NOT NULL,
  `ip_address` VARCHAR(64) NULL,
  `expires_at` DATETIME NOT NULL,
  `consumed_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uniq_rivo_pma_token_hash` (`token_hash`),
  KEY `idx_rivo_pma_sso_instance` (`instance_id`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_filemanager_instances` (
  `instance_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(128) NOT NULL,
  `public_url` VARCHAR(255) NOT NULL,
  `install_path` VARCHAR(255) NOT NULL DEFAULT '/var/www/rivocp-filemanager',
  `filegator_version` VARCHAR(32) NOT NULL DEFAULT '8.0.0',
  `base_chroot_path` VARCHAR(255) NOT NULL DEFAULT '/var/www/clients',
  `sso_enabled` ENUM('y','n') NOT NULL DEFAULT 'y',
  `sso_token_ttl` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `sso_endpoint_path` VARCHAR(128) NOT NULL DEFAULT '/?r=/rivocp-sso',
  `sso_secret_encrypted` TEXT NULL,
  `allow_upload` ENUM('y','n') NOT NULL DEFAULT 'y',
  `allow_download` ENUM('y','n') NOT NULL DEFAULT 'y',
  `allow_archive` ENUM('y','n') NOT NULL DEFAULT 'y',
  `allow_chmod` ENUM('y','n') NOT NULL DEFAULT 'n',
  `max_upload_mb` SMALLINT UNSIGNED NOT NULL DEFAULT 256,
  `blocked_extensions` VARCHAR(255) NOT NULL DEFAULT 'exe,bat,cmd,com,msi,scr',
  `ip_allowlist` TEXT NULL,
  `force_ssl` ENUM('y','n') NOT NULL DEFAULT 'y',
  `active` ENUM('y','n') NOT NULL DEFAULT 'y',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`instance_id`),
  KEY `idx_rivo_fm_server` (`server_id`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_filemanager_sso_tokens` (
  `token_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` INT UNSIGNED NOT NULL,
  `domain_id` INT UNSIGNED NOT NULL,
  `domain` VARCHAR(255) NOT NULL,
  `chroot_path` VARCHAR(255) NOT NULL,
  `system_user` VARCHAR(64) NOT NULL DEFAULT '',
  `rivo_user_id` INT UNSIGNED NOT NULL,
  `sys_groupid` INT UNSIGNED NOT NULL DEFAULT 0,
  `token_hash` CHAR(64) NOT NULL,
  `ip_address` VARCHAR(64) NULL,
  `expires_at` DATETIME NOT NULL,
  `consumed_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uniq_rivo_fm_token_hash` (`token_hash`),
  KEY `idx_rivo_fm_sso_instance` (`instance_id`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
