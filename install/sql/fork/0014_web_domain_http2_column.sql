-- RivoCP Fork Migration 0014: Add enable_spdy (HTTP/2) toggle column to web_domain
ALTER TABLE `web_domain`
  ADD COLUMN IF NOT EXISTS `enable_spdy` ENUM('n','y') NOT NULL DEFAULT 'y' AFTER `rewrite_to_https`;
