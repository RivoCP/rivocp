-- Ensure rivo_integrated_services has config_json for Beszel, CrowdSec Web UI & Fleet Enrollment metadata
ALTER TABLE `rivo_integrated_services`
    ADD COLUMN IF NOT EXISTS `config_json` LONGTEXT NULL AFTER `embed_in_panel`;
