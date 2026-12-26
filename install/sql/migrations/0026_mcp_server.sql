-- RivoCP 0026: Native Streamable HTTP MCP Server (Scoped Bearer Tokens & Usage Audit)

CREATE TABLE IF NOT EXISTS `rivo_mcp_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `token_prefix` VARCHAR(24) NOT NULL,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `scopes` TEXT NOT NULL,
    `created_by` VARCHAR(64) NULL,
    `active` ENUM('y','n') NOT NULL DEFAULT 'y',
    `request_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `last_used_at` TIMESTAMP NULL,
    `last_ip` VARCHAR(45) NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_mcp_tokens_active` (`active`),
    KEY `idx_mcp_tokens_prefix` (`token_prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
