-- RivoCP Fork Migration 0008: CrowdSec Multi-Server Security Module (LAPI Nodes, Decisions & Allowlists)

CREATE TABLE IF NOT EXISTS `rivo_crowdsec_nodes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `name` varchar(128) NOT NULL,
  `role` varchar(32) NOT NULL DEFAULT 'standalone',
  `lapi_url` varchar(255) NOT NULL DEFAULT 'http://127.0.0.1:8080',
  `bouncer_api_key_enc` text DEFAULT NULL,
  `bouncer_type` varchar(32) NOT NULL DEFAULT 'nftables',
  `collections` text DEFAULT NULL,
  `console_enrolled` enum('y','n') NOT NULL DEFAULT 'n',
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  `last_checked_at` datetime DEFAULT NULL,
  `last_status` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rivo_cs_node_server` (`server_id`),
  KEY `idx_rivo_cs_node_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_crowdsec_decisions` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `node_id` int(11) unsigned DEFAULT NULL,
  `scope` varchar(16) NOT NULL DEFAULT 'Ip',
  `value` varchar(128) NOT NULL,
  `decision_type` varchar(16) NOT NULL DEFAULT 'ban',
  `duration` varchar(16) NOT NULL DEFAULT '24h',
  `reason` varchar(255) NOT NULL DEFAULT 'manual',
  `origin` varchar(32) NOT NULL DEFAULT 'rivocp',
  `expires_at` datetime DEFAULT NULL,
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rivo_cs_dec_value` (`value`),
  KEY `idx_rivo_cs_dec_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_crowdsec_allowlists` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 0,
  `cidr` varchar(64) NOT NULL,
  `label` varchar(128) NOT NULL DEFAULT '',
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_cs_allow_cidr` (`server_id`, `cidr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
