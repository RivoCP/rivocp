-- RivoCP Fork Migration 0007: Modern File Transfer Accounts (Pure-FTPd FTPS TLS + OpenSSH internal-sftp Chroot)

CREATE TABLE IF NOT EXISTS `rivo_file_transfer_accounts` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sys_userid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_groupid` int(11) unsigned NOT NULL DEFAULT 1,
  `sys_perm_user` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_group` varchar(5) NOT NULL DEFAULT 'riud',
  `sys_perm_other` varchar(5) NOT NULL DEFAULT '',
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `parent_domain_id` int(11) unsigned NOT NULL DEFAULT 0,
  `protocol` varchar(16) NOT NULL DEFAULT 'sftp',
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL DEFAULT '',
  `ssh_public_key` text DEFAULT NULL,
  `password_auth_enabled` enum('y','n') NOT NULL DEFAULT 'y',
  `require_tls` enum('y','n') NOT NULL DEFAULT 'y',
  `certificate_id` int(11) unsigned DEFAULT NULL,
  `chroot_dir` varchar(255) NOT NULL,
  `quota_mb` int(11) NOT NULL DEFAULT -1,
  `ul_bandwidth_kb` int(11) NOT NULL DEFAULT -1,
  `dl_bandwidth_kb` int(11) NOT NULL DEFAULT -1,
  `allowed_ips` text DEFAULT NULL,
  `active` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_ft_user_server` (`server_id`, `username`),
  KEY `idx_rivo_ft_protocol` (`protocol`),
  KEY `idx_rivo_ft_group` (`sys_groupid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
