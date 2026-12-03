-- RivoCP Fork Migration 0004: Pluggable DNS Providers (BIND9 / PowerDNS / Optional Cloudflare Integration)

CREATE TABLE IF NOT EXISTS `rivo_dns_providers` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `name` varchar(128) NOT NULL,
  `driver` varchar(32) NOT NULL DEFAULT 'bind9',
  `api_token_enc` text DEFAULT NULL,
  `account_id` varchar(128) DEFAULT NULL,
  `endpoint_url` varchar(255) DEFAULT NULL,
  `default_proxied` enum('y','n') NOT NULL DEFAULT 'n',
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`id`),
  KEY `idx_rivo_dns_prov_driver` (`driver`),
  KEY `idx_rivo_dns_prov_group` (`sys_groupid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_dns_zone_bindings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `zone_id` int(11) unsigned NOT NULL,
  `provider_id` int(11) unsigned NOT NULL,
  `external_zone_id` varchar(128) NOT NULL,
  `sync_mode` varchar(16) NOT NULL DEFAULT 'push',
  `proxied_default` enum('y','n') NOT NULL DEFAULT 'n',
  `last_synced_at` datetime DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_dns_zone_provider` (`zone_id`, `provider_id`),
  KEY `idx_rivo_dns_binding_group` (`sys_groupid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_dns_record_meta` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int(11) unsigned NOT NULL,
  `provider_id` int(11) unsigned NOT NULL,
  `external_record_id` varchar(128) DEFAULT NULL,
  `proxied` enum('y','n') NOT NULL DEFAULT 'n',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_dns_rec_meta` (`record_id`, `provider_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
