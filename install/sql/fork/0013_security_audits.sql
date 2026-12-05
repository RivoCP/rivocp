-- RivoCP Fork Migration 0013: Open-Source Security Audit Suite (Lynis, Trivy, testssl.sh)
CREATE TABLE IF NOT EXISTS `rivo_security_audits` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `scanner` varchar(32) NOT NULL DEFAULT 'all',
  `target` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `score` int(11) DEFAULT NULL,
  `grade` varchar(8) DEFAULT NULL,
  `critical_count` int(11) unsigned NOT NULL DEFAULT 0,
  `high_count` int(11) unsigned NOT NULL DEFAULT 0,
  `medium_count` int(11) unsigned NOT NULL DEFAULT 0,
  `low_count` int(11) unsigned NOT NULL DEFAULT 0,
  `findings_json` longtext DEFAULT NULL,
  `summary` varchar(512) NOT NULL DEFAULT '',
  `requested_by` varchar(64) NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rivo_sec_audit_server` (`server_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
