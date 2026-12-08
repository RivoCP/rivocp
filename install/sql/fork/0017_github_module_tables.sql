-- RivoCP Modular GitHub Integration Tables
-- Connections (encrypted tokens), Auto-Deploy Bindings (Docker & Websites), and Webhook Delivery Audit Log
-- Idempotent fork migration

CREATE TABLE IF NOT EXISTS `rivo_github_connections` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sys_userid` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `label` VARCHAR(128) NOT NULL,
    `github_login` VARCHAR(128) NOT NULL DEFAULT '',
    `token_encrypted` TEXT NOT NULL,
    `repos_cache_json` LONGTEXT NULL,
    `repo_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `active` ENUM('n','y') NOT NULL DEFAULT 'y',
    `last_synced_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_github_deployments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `connection_id` BIGINT UNSIGNED NULL,
    `server_id` INT(11) UNSIGNED NOT NULL DEFAULT 1,
    `target_type` VARCHAR(32) NOT NULL DEFAULT 'docker_stack',
    `target_id` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `target_label` VARCHAR(255) NOT NULL DEFAULT '',
    `repo_full_name` VARCHAR(255) NOT NULL,
    `branch` VARCHAR(128) NOT NULL DEFAULT 'main',
    `deploy_path` VARCHAR(255) NOT NULL DEFAULT '',
    `build_command` VARCHAR(512) NOT NULL DEFAULT '',
    `webhook_secret_encrypted` TEXT NOT NULL,
    `github_hook_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `deploy_key_public` TEXT NULL,
    `deploy_key_private_encrypted` TEXT NULL,
    `last_commit_sha` VARCHAR(64) NOT NULL DEFAULT '',
    `last_commit_message` VARCHAR(255) NOT NULL DEFAULT '',
    `last_status` VARCHAR(32) NOT NULL DEFAULT 'idle',
    `last_deployed_at` TIMESTAMP NULL DEFAULT NULL,
    `active` ENUM('n','y') NOT NULL DEFAULT 'y',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gh_deploy_repo` (`repo_full_name`),
    KEY `idx_gh_deploy_target` (`target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rivo_github_webhook_deliveries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `deployment_id` BIGINT UNSIGNED NULL,
    `delivery_id` VARCHAR(128) NOT NULL DEFAULT '',
    `event_name` VARCHAR(64) NOT NULL DEFAULT 'push',
    `repo_full_name` VARCHAR(255) NOT NULL DEFAULT '',
    `branch` VARCHAR(128) NOT NULL DEFAULT '',
    `commit_sha` VARCHAR(64) NOT NULL DEFAULT '',
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `message` VARCHAR(255) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gh_delivery_dep` (`deployment_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
