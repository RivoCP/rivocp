-- RivoCP Fork Migration 0009: Comprehensive Upstream Feature Pack
-- Covers: Web/PHP-FPM/ModSecurity/HTTP1.1/security.txt (#3031, #3654, #4504, #5469, #6425, #6609, #6665, #6675, #6676, #6677, #6839, #6987, #7101),
--         Mail Hardening/Zlib/allow_nets/allowed_senders/DKIM rotation/CTE (#5301, #5441, #6340, #6341, #6402, #6427, #6594, #6707, #6728, #6812, #6912, #7001, #7013),
--         DNS/BIND9/DNSSEC (#4024, #5470, #6439, #6571, #6600),
--         Backup/Multiserver Migration/Ops/CLI/Cron (#482, #4034, #5308, #6261, #6513, #6738, #6774, #6905, #6929, #6957, #7004, #7012, #7107, #7116)

ALTER TABLE `rivo_web_site_profiles`
  ADD COLUMN IF NOT EXISTS `force_http1` enum('y','n') NOT NULL DEFAULT 'n' AFTER `http3_quic_enabled`,
  ADD COLUMN IF NOT EXISTS `modsecurity_enabled` enum('y','n') NOT NULL DEFAULT 'n' AFTER `security_headers_enabled`,
  ADD COLUMN IF NOT EXISTS `modsecurity_crs_enabled` enum('y','n') NOT NULL DEFAULT 'n' AFTER `modsecurity_enabled`,
  ADD COLUMN IF NOT EXISTS `apache_http_port` int(11) unsigned NOT NULL DEFAULT 80 AFTER `apache_backend_port`,
  ADD COLUMN IF NOT EXISTS `apache_https_port` int(11) unsigned NOT NULL DEFAULT 443 AFTER `apache_http_port`,
  ADD COLUMN IF NOT EXISTS `fpm_slowlog_enabled` enum('y','n') NOT NULL DEFAULT 'n' AFTER `modsecurity_crs_enabled`,
  ADD COLUMN IF NOT EXISTS `fpm_slowlog_timeout` varchar(16) NOT NULL DEFAULT '5s' AFTER `fpm_slowlog_enabled`,
  ADD COLUMN IF NOT EXISTS `external_stats_dir` enum('y','n') NOT NULL DEFAULT 'n' AFTER `fpm_slowlog_timeout`,
  ADD COLUMN IF NOT EXISTS `external_error_dir` enum('y','n') NOT NULL DEFAULT 'n' AFTER `external_stats_dir`,
  ADD COLUMN IF NOT EXISTS `security_txt_enabled` enum('y','n') NOT NULL DEFAULT 'n' AFTER `external_error_dir`,
  ADD COLUMN IF NOT EXISTS `security_txt_content` text DEFAULT NULL AFTER `security_txt_enabled`;

CREATE TABLE IF NOT EXISTS `rivo_server_operations` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL,
  `graceful_reload_web` enum('y','n') NOT NULL DEFAULT 'y',
  `fpm_test_before_reload` enum('y','n') NOT NULL DEFAULT 'y',
  `cluster_cron_jitter_sec` int(11) unsigned NOT NULL DEFAULT 0,
  `unified_fpm_socket_dir` enum('y','n') NOT NULL DEFAULT 'y',
  `harden_www_perms_0751` enum('y','n') NOT NULL DEFAULT 'y',
  `bind_rate_limit_rps` int(11) unsigned NOT NULL DEFAULT 15,
  `bind_recursion_local_only` enum('y','n') NOT NULL DEFAULT 'y',
  `bind_dnssec_auto_policy` enum('y','n') NOT NULL DEFAULT 'n',
  `cron_profiling_enabled` enum('y','n') NOT NULL DEFAULT 'n',
  `disabled_monitor_crons` text DEFAULT NULL,
  `hide_docroot_for_clients` enum('y','n') NOT NULL DEFAULT 'n',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_server_ops_server` (`server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_mail_server_hardening` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL,
  `dovecot_zlib_enabled` enum('y','n') NOT NULL DEFAULT 'n',
  `disable_plaintext_auth` enum('y','n') NOT NULL DEFAULT 'y',
  `disable_smtp_auth_port25` enum('y','n') NOT NULL DEFAULT 'y',
  `postfix_address_verify` enum('y','n') NOT NULL DEFAULT 'n',
  `quota_notify_mailbox` enum('y','n') NOT NULL DEFAULT 'y',
  `inherit_alias_spam_policy` enum('y','n') NOT NULL DEFAULT 'y',
  `dkim_auto_rotate_days` int(11) unsigned NOT NULL DEFAULT 0,
  `recursive_forwarding_cte` enum('y','n') NOT NULL DEFAULT 'y',
  `mail_borg_backup_enabled` enum('y','n') NOT NULL DEFAULT 'n',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_mail_hardening_server` (`server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_mail_allowed_senders` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `list_address` varchar(255) NOT NULL,
  `sender_address` varchar(255) NOT NULL,
  `notes` varchar(255) NOT NULL DEFAULT '',
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_allowed_sender` (`server_id`, `list_address`, `sender_address`),
  KEY `idx_rivo_allowed_sender_group` (`sys_groupid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_mail_account_meta` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `mail_user_id` int(11) unsigned NOT NULL,
  `allow_nets` varchar(512) NOT NULL DEFAULT '',
  `notes` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_mail_meta_user` (`mail_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_backup_targets` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `name` varchar(128) NOT NULL,
  `driver` varchar(32) NOT NULL DEFAULT 'borg_remote',
  `repository_url` varchar(512) NOT NULL,
  `ssh_key_encrypted` text DEFAULT NULL,
  `passphrase_encrypted` text DEFAULT NULL,
  `innodb_single_transaction` enum('y','n') NOT NULL DEFAULT 'y',
  `async_execution` enum('y','n') NOT NULL DEFAULT 'y',
  `mail_backup_enabled` enum('y','n') NOT NULL DEFAULT 'n',
  `retention_daily` int(11) unsigned NOT NULL DEFAULT 7,
  `retention_weekly` int(11) unsigned NOT NULL DEFAULT 4,
  `retention_monthly` int(11) unsigned NOT NULL DEFAULT 3,
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`id`),
  KEY `idx_rivo_backup_target_server` (`server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_cluster_migrations` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `resource_type` varchar(32) NOT NULL,
  `resource_id` int(11) unsigned NOT NULL,
  `resource_label` varchar(255) NOT NULL DEFAULT '',
  `source_server_id` int(11) unsigned NOT NULL,
  `target_server_id` int(11) unsigned NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'queued',
  `progress_percent` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `log_output` text DEFAULT NULL,
  `requested_by` int(11) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rivo_mig_status` (`status`),
  KEY `idx_rivo_mig_servers` (`source_server_id`, `target_server_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_cron_meta` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `cron_id` int(11) unsigned NOT NULL,
  `title` varchar(128) NOT NULL DEFAULT '',
  `comment` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_cron_meta_cron` (`cron_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_login_tokens` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_user_id` int(11) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_by` varchar(64) NOT NULL DEFAULT 'cli',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_login_token_hash` (`token_hash`),
  KEY `idx_rivo_login_token_user` (`sys_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
