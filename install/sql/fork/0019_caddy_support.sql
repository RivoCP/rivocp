-- RivoCP Migration 0019: Caddy Webserver Support (per-domain Caddyfile directives)
-- Idempotent for MariaDB 10.11+ / MySQL 8+

ALTER TABLE `web_domain`
    ADD COLUMN IF NOT EXISTS `caddy_directives` MEDIUMTEXT NULL AFTER `nginx_directives`;
