-- RivoCP Fork Migration 0012: Integrated Services (SnappyMail Webmail & Beszel Monitoring) with HMAC-SHA256 SSO
CREATE TABLE IF NOT EXISTS `rivo_integrated_services` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `service_key` varchar(32) NOT NULL,
  `base_url` varchar(255) NOT NULL DEFAULT '',
  `sso_secret_encrypted` text DEFAULT NULL,
  `enabled` enum('y','n') NOT NULL DEFAULT 'n',
  `embed_in_panel` enum('y','n') NOT NULL DEFAULT 'y',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_integrated_service` (`server_id`, `service_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
