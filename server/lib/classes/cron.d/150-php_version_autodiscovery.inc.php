<?php

/*
 * RivoCP Server Daemon — Automatic PHP-FPM Version Discovery
 *
 * Scans each web_server node for installed PHP-FPM versions (Debian/Ubuntu Sury
 * under /etc/php/<ver>/fpm/pool.d and RHEL/Alma/Rocky Remi under /etc/opt/remi/phpXY/php-fpm.d)
 * and registers them automatically in the master server_php table so admins never have
 * to enter PHP paths manually on single-server or multi-server clusters.
 */

class cronjob_php_version_autodiscovery extends cronjob {

	// Run every 15 minutes and immediately on first daemon run
	protected $_schedule = '*/15 * * * *';
	protected $_run_at_new = true;

	public function onRunJob() {
		global $app, $conf;

		$server_id = intval($conf['server_id']);
		if($server_id <= 0) {
			parent::onRunJob();
			return;
		}

		// Only run on web_server nodes
		$server = $app->db->queryOneRecord('SELECT web_server FROM server WHERE server_id = ?', $server_id);
		if(empty($server) || intval($server['web_server']) !== 1) {
			parent::onRunJob();
			return;
		}

		$detected = $this->detectInstalledPhpVersions();
		if(empty($detected)) {
			parent::onRunJob();
			return;
		}

		// Write to master DB (same as db in single-server setups, remote master in multi-server clusters)
		$dbTarget = (isset($app->dbmaster) && is_object($app->dbmaster)) ? $app->dbmaster : $app->db;

		foreach($detected as $php) {
			$existing = $dbTarget->queryOneRecord(
				'SELECT server_php_id, php_fpm_init_script, php_fpm_ini_dir, php_fpm_socket_dir, php_cli_binary
				 FROM server_php
				 WHERE server_id = ? AND (php_fpm_pool_dir = ? OR name = ?)
				 LIMIT 1',
				$server_id,
				$php['php_fpm_pool_dir'],
				$php['name']
			);

			if(!empty($existing)) {
				// Keep paths up-to-date if any field is blank
				if(empty($existing['php_cli_binary']) || empty($existing['php_fpm_socket_dir'])) {
					$dbTarget->query(
						'UPDATE server_php
						 SET php_fpm_init_script = ?, php_fpm_ini_dir = ?, php_fpm_pool_dir = ?, php_fpm_socket_dir = ?, php_cli_binary = ?
						 WHERE server_php_id = ?',
						$php['php_fpm_init_script'],
						$php['php_fpm_ini_dir'],
						$php['php_fpm_pool_dir'],
						$php['php_fpm_socket_dir'],
						$php['php_cli_binary'],
						intval($existing['server_php_id'])
					);
				}
				continue;
			}

			$dbTarget->query(
				'INSERT INTO server_php
				 (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other,
				  server_id, client_id, name, php_fastcgi_binary, php_fastcgi_ini_dir,
				  php_fpm_init_script, php_fpm_ini_dir, php_fpm_pool_dir, php_fpm_socket_dir,
				  php_cli_binary, php_jk_section, active, sortprio)
				 VALUES (1, 1, "riud", "riud", "", ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, "y", ?)',
				$server_id,
				$php['name'],
				$php['php_fastcgi_binary'],
				$php['php_fastcgi_ini_dir'],
				$php['php_fpm_init_script'],
				$php['php_fpm_ini_dir'],
				$php['php_fpm_pool_dir'],
				$php['php_fpm_socket_dir'],
				$php['php_cli_binary'],
				$php['php_jk_section'],
				intval($php['sortprio'])
			);

			$app->log('Auto-registered PHP version ' . $php['name'] . ' on server_id=' . $server_id, LOGLEVEL_DEBUG);
		}

		parent::onRunJob();
	}

	private function detectInstalledPhpVersions() {
		$found = array();

		// Debian / Ubuntu (Sury / Ondrej PPA)
		$debianPools = glob('/etc/php/*/fpm/pool.d', GLOB_ONLYDIR);
		if(is_array($debianPools)) {
			foreach($debianPools as $poolDir) {
				if(!preg_match('#^/etc/php/([0-9]+\.[0-9]+)/fpm/pool\.d$#', $poolDir, $m)) {
					continue;
				}
				$ver = $m[1];
				$socketDir = is_dir('/var/lib/php' . $ver . '-fpm') ? '/var/lib/php' . $ver . '-fpm' : '/run/php';
				$initScript = is_file('/etc/init.d/php' . $ver . '-fpm') ? '/etc/init.d/php' . $ver . '-fpm' : 'php' . $ver . '-fpm';
				$found[$ver] = array(
					'name' => 'PHP ' . $ver,
					'php_fastcgi_binary' => '/usr/bin/php-cgi' . $ver,
					'php_fastcgi_ini_dir' => '/etc/php/' . $ver . '/cgi',
					'php_fpm_init_script' => $initScript,
					'php_fpm_ini_dir' => '/etc/php/' . $ver . '/fpm',
					'php_fpm_pool_dir' => $poolDir,
					'php_fpm_socket_dir' => $socketDir,
					'php_cli_binary' => '/usr/bin/php' . $ver,
					'php_jk_section' => 'php' . $ver,
					'sortprio' => $this->sortPrio($ver),
				);
			}
		}

		// RHEL / AlmaLinux / Rocky Linux (Remi)
		$remiPools = glob('/etc/opt/remi/php*/php-fpm.d', GLOB_ONLYDIR);
		if(is_array($remiPools)) {
			foreach($remiPools as $poolDir) {
				if(!preg_match('#^/etc/opt/remi/php([0-9])([0-9]+)/php-fpm\.d$#', $poolDir, $m)) {
					continue;
				}
				$ver = $m[1] . '.' . $m[2];
				$nd = $m[1] . $m[2];
				$found[$ver] = array(
					'name' => 'PHP ' . $ver,
					'php_fastcgi_binary' => '/opt/remi/php' . $nd . '/root/usr/bin/php-cgi',
					'php_fastcgi_ini_dir' => '/etc/opt/remi/php' . $nd,
					'php_fpm_init_script' => 'php' . $nd . '-php-fpm',
					'php_fpm_ini_dir' => '/etc/opt/remi/php' . $nd,
					'php_fpm_pool_dir' => $poolDir,
					'php_fpm_socket_dir' => '/var/opt/remi/php' . $nd . '/run/php-fpm',
					'php_cli_binary' => '/usr/bin/php' . $nd,
					'php_jk_section' => 'php' . $nd,
					'sortprio' => $this->sortPrio($ver),
				);
			}
		}

		return array_values($found);
	}

	private function sortPrio($ver) {
		$map = array(
			'8.5' => 10,
			'8.4' => 20,
			'8.3' => 30,
			'8.2' => 40,
			'8.1' => 50,
		);
		return isset($map[$ver]) ? $map[$ver] : 100;
	}
}
