<?php
/*
  Copyright (c) 2007-2011, Till Brehm, projektfarm Gmbh
  All rights reserved.

  Redistribution and use in source and binary forms, with or without modification,
  are permitted provided that the following conditions are met:

 * Redistributions of source code must retain the above copyright notice,
  this list of conditions and the following disclaimer.
 * Redistributions in binary form must reproduce the above copyright notice,
  this list of conditions and the following disclaimer in the documentation
  and/or other materials provided with the distribution.
 * Neither the name of ISPConfig nor the names of its contributors
  may be used to endorse or promote products derived from this software without
  specific prior written permission.

  THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
  ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
  WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
  IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
  INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
  BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
  DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY
  OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
  NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
  EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 */

define('SCRIPT_PATH', dirname($_SERVER["SCRIPT_FILENAME"]));
require SCRIPT_PATH."/lib/config.inc.php";

// Acquire atomic exclusive lock to prevent concurrent server.php instances
$lock_file = $conf['temppath'] . $conf['fs_div'] . '.ispconfig_lock';
$lock_fp = @fopen($lock_file, 'c+');
if ($lock_fp === false) {
	print @date('d.m.Y-H:i').' - WARNING - Unable to open lockfile ' . $lock_file . '.' . "\n";
	exit;
}
if (!flock($lock_fp, LOCK_EX | LOCK_NB)) {
	$pid = trim((string)@stream_get_contents($lock_fp));
	print @date('d.m.Y-H:i').' - WARNING - There is already an instance of server.php running' . (preg_match('/^[0-9]+$/', $pid) ? ' with pid ' . $pid : '') . '.' . "\n";
	fclose($lock_fp);
	exit;
}
ftruncate($lock_fp, 0);
rewind($lock_fp);
fwrite($lock_fp, (string)getmypid());
fflush($lock_fp);

// Parse CLI flags: --debug, --daemon, --interval=<seconds> (1..60, default 3)
$isDaemonMode = false;
$daemonInterval = 3;
$debugFlag = false;
foreach (array_slice($argv ?? [], 1) as $cliArg) {
	if ($cliArg === '--debug') {
		$debugFlag = true;
		$conf['log_priority'] = 0;
	} elseif ($cliArg === '--daemon') {
		$isDaemonMode = true;
	} elseif (preg_match('/^--interval=(\d+)$/', $cliArg, $im)) {
		$daemonInterval = max(1, min(60, (int) $im[1]));
	}
}
@chmod($lock_file, 0600);

if($conf['log_priority'] <= LOGLEVEL_DEBUG) print 'Set Lock: ' . $lock_file . "\n";

require SCRIPT_PATH."/lib/app.inc.php";

$app->setCaller('server');

set_time_limit(0);
ini_set('error_reporting', E_ALL & ~E_NOTICE);

// make sure server_id is always an int
$conf['server_id'] = intval($conf['server_id']);

/*
 * Try to Load the server configuration from the master-db
 */
if (is_object($app->dbmaster) && $app->dbmaster->testConnection()) {
	$server_db_record = $app->dbmaster->queryOneRecord("SELECT * FROM server WHERE server_id = ?", $conf['server_id']);

	if(!is_array($server_db_record)) die('Unable to load the server configuration from database.');

	//* Get the number of the last processed datalog_id, if the id of the local server
	//* is > then the one of the remote system, then use the local ID as we might not have
	//* reached the remote server during the last run then.
	$local_server_db_record = $app->db->queryOneRecord("SELECT * FROM server WHERE server_id = ?", $conf['server_id']);
	$conf['last_datalog_id'] = (int) max($server_db_record['updated'], $local_server_db_record['updated']);
	unset($local_server_db_record);

	$conf['mirror_server_id'] = (int) $server_db_record['mirror_server_id'];

	// Load the ini_parser
	$app->uses('ini_parser');

	// Get server configuration
	$conf['serverconfig'] = $app->ini_parser->parse_ini_string(stripslashes($server_db_record['config']));

	// Set the loglevel
    if($debugFlag) {
        $conf['log_priority'] = 0;
    } else {
	    $conf['log_priority'] = intval($conf['serverconfig']['server']['loglevel']);
    }

	// Set level from which admin should be notified by email
	if(!isset($conf['serverconfig']['server']['admin_notify_events']) || $conf['serverconfig']['server']['admin_notify_events'] == '') $conf['serverconfig']['server']['admin_notify_events'] = 3;
	$conf['admin_notify_priority'] = intval($conf['serverconfig']['server']['admin_notify_events']);

	// we do not need this variable anymore
	unset($server_db_record);

	// retrieve admin email address for notifications
	$sys_ini = $app->db->queryOneRecord("SELECT * FROM sys_ini WHERE sysini_id = 1");
	$conf['sys_ini'] = $app->ini_parser->parse_ini_string(stripslashes($sys_ini['config']));
	$conf['admin_mail'] = (isset($conf['sys_ini']['mail']['admin_mail']) ? $conf['sys_ini']['mail']['admin_mail'] : '');
	$conf['server_sender_mail'] = (isset($conf['sys_ini']['mail']['server_sender_mail']) ? $conf['sys_ini']['mail']['server_sender_mail'] : '');
	unset($sys_ini);

	/*
	 * Save the rescue-config only when changed (avoids unnecessary disk writes every minute)
	 */
	$tmp['serverconfig']['server']['loglevel'] = $conf['log_priority'];
	$tmp['serverconfig']['rescue'] = $conf['serverconfig']['rescue'];
	$rescue_file = dirname(__FILE__) . "/temp/rescue_module_serverconfig.ser.txt";
	$rescue_payload = serialize($tmp);
	$existing_rescue = is_file($rescue_file) ? @file_get_contents($rescue_file) : false;
	if ($existing_rescue !== $rescue_payload) {
		$rescue_tmp = $rescue_file . '.tmp.' . getmypid();
		if (@file_put_contents($rescue_tmp, $rescue_payload, LOCK_EX) !== false) {
			@chmod($rescue_tmp, 0600);
			@rename($rescue_tmp, $rescue_file);
		}
	}
	unset($tmp, $rescue_payload, $existing_rescue);

} else {
	/*
	 * The master-db is not available.
	 * Problem: because we need to start the rescue-module (to rescue the DB if this IS the
	 * server, the master-db is running at) we have to initialize some config...
	 */

	/*
	 * If there is a temp-file with the data we could get from the database, then we use it
	 */
	$tmp = array();
	if (file_exists(dirname(__FILE__) . "/temp/rescue_module_serverconfig.ser.txt")){
		$tmp = unserialize(file_get_contents(dirname(__FILE__) . "/temp/rescue_module_serverconfig.ser.txt"), ['allowed_classes' => false]);
	}

	// maxint at 32 and 64 bit systems
	$conf['last_datalog_id'] = intval('9223372036854775807');

	// no mirror
	$conf['mirror_server_id'] = 0;

	// Set the loglevel
	$conf['log_priority'] = (isset($tmp['serverconfig']['server']['loglevel']))? $tmp['serverconfig']['server']['loglevel'] : LOGLEVEL_ERROR;
	/*
	 * Set the configuration to rescue the database
	 */
	if (isset($tmp['serverconfig']['rescue'])){
		$conf['serverconfig']['rescue'] = $tmp['serverconfig']['rescue'];
	}
	else{
		$conf['serverconfig']['rescue']['try_rescue'] = 'n';
	}
	// we do not need this variable anymore
	unset($tmp);
}

/** Do we need to start the core-modules */


$needStartCore = true;

/*
 * Next we try to process the datalog
 */
if (is_object($app->db) && $app->db->testConnection() && is_object($app->dbmaster) && $app->dbmaster->testConnection()) {

	// Check if there is anything to update
	if ($conf['mirror_server_id'] > 0) {
		$tmp_rec = $app->dbmaster->queryOneRecord("SELECT count(server_id) as number from sys_datalog WHERE datalog_id > ? AND (server_id = ? OR server_id = ? OR server_id = 0)", $conf['last_datalog_id'], $conf['server_id'], $conf['mirror_server_id']);
	} else {
		$tmp_rec = $app->dbmaster->queryOneRecord("SELECT count(server_id) as number from sys_datalog WHERE datalog_id > ? AND (server_id = ? OR server_id = 0)", $conf['last_datalog_id'], $conf['server_id']);
	}

	if(is_array($tmp_rec)) {
		$tmp_num_records = $tmp_rec['number'];
	} else {
		$tmp_num_records = 0;
		$app->log('Unable to read the datalog of the master server, no changes processed.', LOGLEVEL_ERROR);
	}
	unset($tmp_rec);

	//** Load required base-classes
	$app->uses('modules,plugins,file,services,system');
	//** Load the modules that are in the mods-enabled folder
	$app->modules->loadModules('all');
	//** Load the plugins that are in the plugins-enabled folder
	$app->plugins->loadPlugins('all');

	$app->plugins->raiseAction('server_plugins_loaded', '');

	$processCycle = static function () use ($app, &$conf): void {
		$srv = $app->dbmaster->queryOneRecord("SELECT updated, mirror_server_id FROM server WHERE server_id = ?", $conf['server_id']);
		$loc = $app->db->queryOneRecord("SELECT updated FROM server WHERE server_id = ?", $conf['server_id']);
		if (is_array($srv) && is_array($loc)) {
			$conf['last_datalog_id'] = (int) max($srv['updated'], $loc['updated']);
			$conf['mirror_server_id'] = (int) $srv['mirror_server_id'];
		}

		if ($conf['mirror_server_id'] > 0) {
			$rec = $app->dbmaster->queryOneRecord("SELECT count(server_id) as number from sys_datalog WHERE datalog_id > ? AND (server_id = ? OR server_id = ? OR server_id = 0)", $conf['last_datalog_id'], $conf['server_id'], $conf['mirror_server_id']);
		} else {
			$rec = $app->dbmaster->queryOneRecord("SELECT count(server_id) as number from sys_datalog WHERE datalog_id > ? AND (server_id = ? OR server_id = 0)", $conf['last_datalog_id'], $conf['server_id']);
		}
		$num = is_array($rec) ? (int) $rec['number'] : 0;

		if ($num > 0 && ($app->modules->load_failed || $app->plugins->load_failed)) {
			$app->log('Not all modules and plugins could be loaded, the ' . $num . ' queued changes are not processed.', LOGLEVEL_WARN);
		} elseif ($num > 0) {
			$app->log("Found {$num} changes, starting update process.", LOGLEVEL_DEBUG);
			$app->modules->processDatalog();
		}
		$app->modules->processActions();
		$app->services->processDelayedActions();
	};

	if ($isDaemonMode) {
		$daemonRunning = true;
		if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
			pcntl_async_signals(true);
			$stopHandler = static function () use (&$daemonRunning): void {
				$daemonRunning = false;
			};
			pcntl_signal(SIGTERM, $stopHandler);
			pcntl_signal(SIGINT, $stopHandler);
		}
		$app->log("RivoCP realtime daemon started (interval={$daemonInterval}s, pid=" . getmypid() . ').', LOGLEVEL_DEBUG);
		while ($daemonRunning) {
			try {
				if (is_object($app->db) && $app->db->testConnection() && is_object($app->dbmaster) && $app->dbmaster->testConnection()) {
					$processCycle();
				}
			} catch (Throwable $e) {
				$app->log('Daemon cycle error: ' . get_class($e) . ': ' . $e->getMessage(), LOGLEVEL_ERROR);
			}
			// Recycle process cleanly if memory exceeds 256 MB (systemd restarts it immediately)
			if (memory_get_usage(true) > 256 * 1024 * 1024) {
				$app->log('RivoCP daemon reached 256 MB memory ceiling, exiting cleanly for systemd restart.', LOGLEVEL_WARN);
				break;
			}
			for ($s = 0; $s < $daemonInterval && $daemonRunning; $s++) {
				sleep(1);
			}
		}
	} else {
		if ($tmp_num_records > 0 && ($app->modules->load_failed || $app->plugins->load_failed)) {
			//* Without all modules and plugins the changes would be applied incompletely, they stay queued
			$app->log('Not all modules and plugins could be loaded, the '.$tmp_num_records.' queued changes are not processed.', LOGLEVEL_WARN);
		} elseif ($tmp_num_records > 0) {
			$app->log("Found $tmp_num_records changes, starting update process.", LOGLEVEL_DEBUG);
			//** Go through the sys_datalog table and call the processing functions
			//** from the modules that are hooked on to the table actions
			$app->modules->processDatalog();
		}
		//** Process actions from sys_remoteaction table
		$app->modules->processActions();
		//** Restart services that need to after configuration
		$app->services->processDelayedActions();
	}
	//** All modules are already loaded and processed, so there is NO NEED to load the core once again...
	$needStartCore = false;

} else {
	if (!is_object($app->db) || !$app->db->testConnection()) {
		$app->log('Unable to connect to local server.' . (is_object($app->db) ? $app->db->errorMessage : ''), LOGLEVEL_WARN);
	} else {
		$app->log('Unable to connect to master server.' . (is_object($app->dbmaster) ? $app->dbmaster->errorMessage : ''), LOGLEVEL_WARN);
	}
}

/*
 * Under normal circumstances the system was loaded and all updates are done.
 * but if we do not have to update anything or if the database is not accessible, then we
 * have to start the core-system (if the database is accessible, we need the core because of the
 * monitoring. If the databse is NOT accessible, we need the core because of rescue the db...
 */
if ($needStartCore) {
	// Write the log
	$app->log('No Updated records found, starting only the core.', LOGLEVEL_DEBUG);
	// Load required base-classes
	$app->uses('modules,plugins,file,services');
	// Load the modules that are im the mods-core folder
	$app->modules->loadModules('core');
	// Load the plugins that are in the f folder
	//$app->plugins->loadPlugins('core');
}


// Release and remove lock
if (isset($lock_fp) && is_resource($lock_fp)) {
	@flock($lock_fp, LOCK_UN);
	@fclose($lock_fp);
}
@unlink($lock_file);
$app->log('Remove Lock: ' . $lock_file, LOGLEVEL_DEBUG);


die("finished server.php.\n");
?>
