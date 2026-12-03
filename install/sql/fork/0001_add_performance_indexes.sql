-- Fork Migration 0001: Add missing performance indexes on hot tables
-- Compatible with both MariaDB 10/11+ and MySQL 8.0/8.4+ (idempotent via INFORMATION_SCHEMA)

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sys_datalog' AND index_name = 'idx_fork_sys_datalog_server_id'),
    'SELECT 1',
    'ALTER TABLE `sys_datalog` ADD INDEX `idx_fork_sys_datalog_server_id` (`server_id`, `datalog_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sys_log' AND index_name = 'idx_fork_sys_log_server_level_tstamp'),
    'SELECT 1',
    'ALTER TABLE `sys_log` ADD INDEX `idx_fork_sys_log_server_level_tstamp` (`server_id`, `loglevel`, `tstamp`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sys_session' AND index_name = 'idx_fork_sys_session_last_updated'),
    'SELECT 1',
    'ALTER TABLE `sys_session` ADD INDEX `idx_fork_sys_session_last_updated` (`last_updated`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'web_domain' AND index_name = 'idx_fork_web_domain_server_type_active'),
    'SELECT 1',
    'ALTER TABLE `web_domain` ADD INDEX `idx_fork_web_domain_server_type_active` (`server_id`, `type`, `active`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'web_domain' AND index_name = 'idx_fork_web_domain_parent'),
    'SELECT 1',
    'ALTER TABLE `web_domain` ADD INDEX `idx_fork_web_domain_parent` (`parent_domain_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'web_database' AND index_name = 'idx_fork_web_database_parent'),
    'SELECT 1',
    'ALTER TABLE `web_database` ADD INDEX `idx_fork_web_database_parent` (`parent_domain_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'web_database' AND index_name = 'idx_fork_web_database_server_active'),
    'SELECT 1',
    'ALTER TABLE `web_database` ADD INDEX `idx_fork_web_database_server_active` (`server_id`, `active`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'dns_rr' AND index_name = 'idx_fork_dns_rr_zone_type_active'),
    'SELECT 1',
    'ALTER TABLE `dns_rr` ADD INDEX `idx_fork_dns_rr_zone_type_active` (`zone`, `type`, `active`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'mail_user' AND index_name = 'idx_fork_mail_user_server_login'),
    'SELECT 1',
    'ALTER TABLE `mail_user` ADD INDEX `idx_fork_mail_user_server_login` (`server_id`, `login`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'client' AND index_name = 'idx_fork_client_parent'),
    'SELECT 1',
    'ALTER TABLE `client` ADD INDEX `idx_fork_client_parent` (`parent_client_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
