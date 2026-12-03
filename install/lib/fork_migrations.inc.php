<?php

/*
Copyright (c) 2026, gOOvER
All rights reserved.

Collision-free database migration runner for fork-specific schema changes.
All fork migrations live in install/sql/fork/ (e.g. 0001_add_indexes.sql)
with optional PHP hooks in install/patches/fork/ (e.g. 0001_add_indexes.php).
They are tracked in `sys_fork_migrations` so they never collide with
upstream `install/sql/incremental/upd_XXXX.sql` and `server.dbversion`.
*/

if(!function_exists('runForkMigrations')) {
	function runForkMigrations($inst, $conf) {
		$fork_sql_dir = realpath(dirname(__FILE__).'/../').'/sql/fork';
		$fork_patch_dir = realpath(dirname(__FILE__).'/../').'/patches/fork';

		if(!is_dir($fork_sql_dir)) {
			return;
		}

		//* Ensure tracking table exists
		$inst->db->query(
			"CREATE TABLE IF NOT EXISTS ?? (
				`migration` varchar(128) NOT NULL,
				`applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				`checksum` char(64) NOT NULL,
				PRIMARY KEY (`migration`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
			$conf['mysql']['database'] . '.sys_fork_migrations'
		);

		$sql_files = glob($fork_sql_dir . '/*.sql');
		if(!is_array($sql_files) || empty($sql_files)) {
			return;
		}
		sort($sql_files, SORT_STRING);

		$applied_rows = $inst->db->queryAllRecords(
			"SELECT migration FROM ??",
			$conf['mysql']['database'] . '.sys_fork_migrations'
		);
		$applied = [];
		if(is_array($applied_rows)) {
			foreach($applied_rows as $row) {
				if(isset($row['migration'])) {
					$applied[$row['migration']] = true;
				}
			}
		}

		foreach($sql_files as $sql_file) {
			$migration_name = basename($sql_file);
			if(isset($applied[$migration_name])) {
				continue;
			}

			$base_name = pathinfo($migration_name, PATHINFO_FILENAME);
			$php_patch_file = $fork_patch_dir . '/' . $base_name . '.php';
			$php_patch = null;

			if(is_file($php_patch_file)) {
				include_once $php_patch_file;
				$class_name = 'fork_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $base_name);
				if(class_exists($class_name)) {
					$php_patch = new $class_name;
				} else {
					swriteln('WARNING: Fork PHP patch file: ' . $php_patch_file . ' does not define class ' . $class_name);
				}
			}

			if(is_object($php_patch) && method_exists($php_patch, 'onBeforeSQL')) {
				$php_patch->onBeforeSQL();
				swriteln('Executed fork PHP patch onBeforeSQL(): ' . $php_patch_file);
			}

			$cmd = 'mysql ' . mysql_admin_option()
				. ' --default-character-set=' . escapeshellarg($conf['mysql']['charset'])
				. ' --force ' . escapeshellarg($conf['mysql']['database'])
				. ' < ' . escapeshellarg($sql_file)
				. ' >> /var/log/ispconfig_install.log 2>> /var/log/ispconfig_install.log';
			system($cmd, $ret);

			swriteln('Loaded fork SQL migration: ' . $migration_name);

			if(is_object($php_patch) && method_exists($php_patch, 'onAfterSQL')) {
				$php_patch->onAfterSQL();
				swriteln('Executed fork PHP patch onAfterSQL(): ' . $php_patch_file);
			}

			if($ret === 0) {
				$checksum = hash_file('sha256', $sql_file);
				$inst->db->query(
					"INSERT INTO ?? (migration, checksum) VALUES (?, ?)",
					$conf['mysql']['database'] . '.sys_fork_migrations',
					$migration_name,
					$checksum
				);
			} else {
				swriteln('WARNING: Fork SQL migration exited with code ' . intval($ret) . ': ' . $migration_name);
			}
		}
	}
}
