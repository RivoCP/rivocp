<?php

/**
 * RivoCP Server Daemon Plugin — Automated Database Engine Installer & MariaDB Version Switcher.
 *
 * Security: Strictly allowlists known database engines and official MariaDB versions.
 * Never executes arbitrary shell commands from sys_datalog payloads.
 */
class rivo_database_engine_ops_plugin {

	public $plugin_name = 'rivo_database_engine_ops_plugin';
	public $class_name  = 'rivo_database_engine_ops_plugin';

	public function onInstall() {
		global $conf;

		return !empty($conf['services']['db']);
	}

	public function onLoad() {
		global $app;

		$app->plugins->registerEvent('rivo_database_engine_ops_insert', $this->plugin_name, 'handleOperation');
		$app->plugins->registerEvent('rivo_database_engine_ops_update', $this->plugin_name, 'handleOperation');
	}

	public function handleOperation($event_name, $data) {
		global $app;

		$payload = isset($data['new']) && is_array($data['new']) ? $data['new'] : array();
		$operation = isset($payload['operation']) ? (string)$payload['operation'] : '';

		if ($operation === 'install_database_engine') {
			$engine = isset($payload['engine']) ? strtolower(trim((string)$payload['engine'])) : '';
			$cmd = $this->safeInstallCommand($engine);
			if ($cmd === null) {
				$app->log('Rejected unsupported database engine install request: ' . $engine, LOGLEVEL_WARN);
				return;
			}
			$this->executeLogged("install_database_engine:{$engine}", $cmd);
			return;
		}

		if ($operation === 'install_database_admin_app') {
			$appId = isset($payload['app_id']) ? strtolower(trim((string)$payload['app_id'])) : '';
			$cmd = $this->safeAdminAppInstallCommand($appId);
			if ($cmd === null) {
				$app->log('Rejected unsupported database admin app install request: ' . $appId, LOGLEVEL_WARN);
				return;
			}
			$this->executeLogged("install_database_admin_app:{$appId}", $cmd);
			return;
		}

		if ($operation === 'mariadb_switch_version') {
			$version = isset($payload['target_version']) ? trim((string)$payload['target_version']) : '';
			$allowed = array('10.11', '11.4', '11.8', '12.0', '12.1', '12.2', '12.3', '13.0');
			if (!in_array($version, $allowed, true)) {
				$app->log('Rejected unsupported MariaDB target version: ' . $version, LOGLEVEL_WARN);
				return;
			}
			$cmd = sprintf(
				'curl -LsS https://r.mariadb.com/downloads/mariadb_repo_setup | bash -s -- --mariadb-server-version="mariadb-%s" && apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server mariadb-client && systemctl restart mariadb && mariadb-upgrade --force',
				$version
			);
			$this->executeLogged("mariadb_switch_version:{$version}", $cmd);
		}
	}

	private function safeInstallCommand($engine) {
		switch ($engine) {
			case 'dragonfly':
				return 'curl -fsSLo /usr/share/keyrings/dragonfly-keyring.public https://packages.dragonflydb.io/pgp-key.public && curl -fsSLo /etc/apt/sources.list.d/dragonfly.sources https://packages.dragonflydb.io/dragonfly.sources && apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y dragonfly && systemctl enable --now dragonfly';
			case 'valkey':
				return 'apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y valkey && systemctl enable --now valkey-server';
			case 'redis':
				return 'apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y redis-server && systemctl enable --now redis-server';
			case 'keydb':
				return 'apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y keydb-server && systemctl enable --now keydb-server';
			case 'postgresql':
				return 'apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y postgresql postgresql-contrib && systemctl enable --now postgresql';
			case 'mongodb':
				return 'curl -fsSL https://www.mongodb.org/static/pgp/server-8.0.asc | gpg --dearmor -o /usr/share/keyrings/mongodb-server-8.0.gpg && . /etc/os-release && echo "deb [ signed-by=/usr/share/keyrings/mongodb-server-8.0.gpg ] https://repo.mongodb.org/apt/ubuntu ${VERSION_CODENAME:-noble}/mongodb-org/8.0 multiverse" > /etc/apt/sources.list.d/mongodb-org-8.0.list && apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y mongodb-org && systemctl enable --now mongod';
			case 'mariadb':
				return 'apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server && systemctl enable --now mariadb';
			default:
				return null;
		}
	}

	private function safeAdminAppInstallCommand($appId) {
		switch ($appId) {
			case 'adminer':
				return 'mkdir -p /usr/local/rivocp/apps/adminer && curl -fsSLo /usr/local/rivocp/apps/adminer/index.php https://www.adminer.org/latest.php && chown -R rivocp:rivocp /usr/local/rivocp/apps/adminer && chmod 644 /usr/local/rivocp/apps/adminer/index.php';
			case 'redis-commander':
				return 'npm install -g redis-commander && cat <<\'EOF\' > /etc/systemd/system/rivocp-redis-commander.service
[Unit]
Description=RivoCP Redis Commander Web UI
After=network.target

[Service]
Type=simple
ExecStart=/usr/bin/env redis-commander --address 127.0.0.1 --port 8081 --url-prefix /redis-commander
Restart=on-failure
NoNewPrivileges=true
ProtectSystem=strict

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload && systemctl enable --now rivocp-redis-commander';
			case 'mongo-express':
				return 'npm install -g mongo-express && cat <<\'EOF\' > /etc/systemd/system/rivocp-mongo-express.service
[Unit]
Description=RivoCP Mongo Express Web UI
After=network.target

[Service]
Type=simple
Environment=ME_CONFIG_SITE_BASEURL=/mongo-express/
Environment=VCAP_APP_HOST=127.0.0.1
Environment=VCAP_APP_PORT=8082
ExecStart=/usr/bin/env mongo-express
Restart=on-failure
NoNewPrivileges=true
ProtectSystem=strict

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload && systemctl enable --now rivocp-mongo-express';
			case 'pgadmin4':
				return 'curl -fsS https://www.pgadmin.org/static/packages_pgadmin_org.pub | gpg --dearmor -o /usr/share/keyrings/packages-pgadmin-org.gpg && . /etc/os-release && echo "deb [signed-by=/usr/share/keyrings/packages-pgadmin-org.gpg] https://ftp.postgresql.org/pub/pgadmin/pgadmin4/apt/${VERSION_CODENAME:-noble} pgadmin4 main" > /etc/apt/sources.list.d/pgadmin4.list && apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y pgadmin4-web';
			default:
				return null;
		}
	}

	private function executeLogged($label, $command) {
		global $app;

		$logFile = '/var/log/rivocp/db-engine-ops.log';
		$header = sprintf("[%s] START %s\n", date('c'), $label);
		@file_put_contents($logFile, $header, FILE_APPEND);
		$app->log('Executing RivoCP DB operation: ' . $label, LOGLEVEL_DEBUG);

		$exitCode = 0;
		$output = array();
		exec('bash -lc ' . escapeshellarg($command) . ' >> ' . escapeshellarg($logFile) . ' 2>&1', $output, $exitCode);

		$footer = sprintf("[%s] END %s (exit=%d)\n", date('c'), $label, $exitCode);
		@file_put_contents($logFile, $footer, FILE_APPEND);

		if ($exitCode !== 0) {
			$app->log("RivoCP DB operation {$label} failed with exit code {$exitCode} (see {$logFile})", LOGLEVEL_ERROR);
		} else {
			$app->log("RivoCP DB operation {$label} completed successfully.", LOGLEVEL_DEBUG);
		}
	}
}
