-- RivoCP Fork Migration 0016: Docker & Compose Stack Management (NGINX & Traefik v3 Routing)
CREATE TABLE IF NOT EXISTS `rivo_docker_stacks` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `server_id` int(11) unsigned NOT NULL DEFAULT 1,
  `stack_name` varchar(64) NOT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `proxy_mode` varchar(16) NOT NULL DEFAULT 'nginx',
  `internal_port` int(11) unsigned NOT NULL DEFAULT 8080,
  `git_repo` varchar(255) DEFAULT NULL,
  `git_branch` varchar(64) NOT NULL DEFAULT 'main',
  `compose_path` varchar(120) NOT NULL DEFAULT 'compose.yaml',
  `webhook_secret_encrypted` text DEFAULT NULL,
  `compose_yaml` longtext NOT NULL,
  `env_vars_encrypted` text DEFAULT NULL,
  `cpu_limit` varchar(16) NOT NULL DEFAULT '1.0',
  `memory_limit` varchar(16) NOT NULL DEFAULT '512m',
  `ssl_enabled` enum('y','n') NOT NULL DEFAULT 'y',
  `desired_state` varchar(16) NOT NULL DEFAULT 'running',
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rivo_docker_stack` (`server_id`, `stack_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
