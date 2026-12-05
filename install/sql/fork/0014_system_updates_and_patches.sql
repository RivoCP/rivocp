-- RivoCP Fork Migration 0014: 1-Click System Updates & Signed Micro-Patch / Hotfix Engine
CREATE TABLE IF NOT EXISTS `rivo_update_jobs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `job_type` varchar(32) NOT NULL DEFAULT 'full_update',
  `channel` varchar(16) NOT NULL DEFAULT 'stable',
  `patch_id` varchar(64) DEFAULT NULL,
  `payload_json` longtext DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `output` text DEFAULT NULL,
  `requested_by` varchar(64) NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rivo_update_server_status` (`server_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
