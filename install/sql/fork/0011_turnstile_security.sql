-- RivoCP Fork Migration 0011: Cloudflare Turnstile Bot Protection Settings
-- Idempotent & collision-free with upstream upd_XXXX.sql migrations.

CREATE TABLE IF NOT EXISTS `rivo_turnstile_settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `enabled` ENUM('y','n') NOT NULL DEFAULT 'n',
  `site_key` VARCHAR(128) NOT NULL DEFAULT '',
  `secret_key_encrypted` TEXT NULL,
  `allowed_hostnames` VARCHAR(512) NOT NULL DEFAULT '',
  `theme` VARCHAR(16) NOT NULL DEFAULT 'auto',
  `mode` VARCHAR(24) NOT NULL DEFAULT 'managed',
  `updated_by` INT UNSIGNED NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
