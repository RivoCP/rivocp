-- RivoCP Fork Migration 0013: Add email and display_name profile columns to sys_user
ALTER TABLE `sys_user`
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(255) NOT NULL DEFAULT '' AFTER `username`,
  ADD COLUMN IF NOT EXISTS `display_name` VARCHAR(128) NOT NULL DEFAULT '' AFTER `email`;
