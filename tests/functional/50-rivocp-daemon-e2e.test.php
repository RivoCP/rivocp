<?php
/*
 * RivoCP End-to-End Daemon Integration Test:
 * Verifies that:
 * 1. All RivoCP fork SQL tables (migrations 0001..0008) exist in MariaDB.
 * 2. sys_datalog entries written in RivoCP's exact Eloquent/RecordsDatalog format
 *    (web_domain, mail_domain, mail_user, dns_soa, dns_rr) are picked up and executed
 *    cleanly by the real server.sh daemon (Apache2 vhost, Dovecot Maildir, BIND9 zone).
 */

test('all RivoCP fork schema tables (migrations 0001..0008) exist in dbispconfig', function (TestContext $t) {
	$requiredTables = array(
		'personal_access_tokens',
		'rivo_certificates',
		'rivo_mail_domain_security',
		'rivo_mail_app_passwords',
		'rivo_dns_providers',
		'rivo_dns_zone_bindings',
		'rivo_dns_record_meta',
		'rivo_web_site_profiles',
		'rivo_database_instances',
		'rivo_file_transfer_accounts',
		'rivo_crowdsec_nodes',
		'rivo_crowdsec_decisions',
		'rivo_crowdsec_allowlists',
	);

	foreach ($requiredTables as $table) {
		$found = $t->sqlValue('SHOW TABLES LIKE ?', $table);
		$t->assertEquals($table, $found, "RivoCP table {$table} exists");
	}
});

test('server.sh daemon executes RivoCP-formatted sys_datalog entries for Mail & DNS', function (TestContext $t) {
	$domain = $t->uid('rivodaemon') . '.test';
	$email = 'ops@' . $domain;
	$now = time();

	// 1. Insert mail_domain + RivoCP-formatted sys_datalog
	$t->sql(
		"INSERT INTO mail_domain (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, domain, active) VALUES (1, 1, 'riud', 'riud', '', 1, ?, 'y')",
		$domain
	);
	$mailDomainId = (int) $t->sqlValue('SELECT domain_id FROM mail_domain WHERE domain = ?', $domain);
	$t->assertTrue($mailDomainId > 0, 'mail_domain inserted');

	$mdRow = array('domain_id' => $mailDomainId, 'server_id' => 1, 'domain' => $domain, 'active' => 'y');
	$t->sql(
		"INSERT INTO sys_datalog (server_id, dbtable, dbidx, action, tstamp, user, data, status, error, session_id) VALUES (1, 'mail_domain', ?, 'i', ?, 'admin', ?, 'pending', '', '')",
		'domain_id:' . $mailDomainId,
		$now,
		serialize(array('new' => $mdRow, 'old' => array()))
	);

	// 2. Insert mail_user + RivoCP-formatted sys_datalog
	$maildir = '/var/vmail/' . $domain . '/ops';
	$hash = crypt('RivoDaemon123!', '$6$rounds=5000$rivocpdaemontest$');
	$t->sql(
		"INSERT INTO mail_user (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, email, login, password, uid, gid, homedir, maildir, maildir_format, quota, postfix, access, disableimap, disablepop3, disablesmtp) VALUES (1, 1, 'riud', 'riud', '', 1, ?, ?, ?, 5000, 5000, '/var/vmail', ?, 'maildir', 0, 'y', 'y', 'n', 'n', 'n')",
		$email,
		$email,
		$hash,
		$maildir
	);
	$mailUserId = (int) $t->sqlValue('SELECT mailuser_id FROM mail_user WHERE email = ?', $email);
	$t->assertTrue($mailUserId > 0, 'mail_user inserted');

	$muRow = array(
		'mailuser_id' => $mailUserId,
		'server_id' => 1,
		'email' => $email,
		'login' => $email,
		'password' => $hash,
		'uid' => 5000,
		'gid' => 5000,
		'homedir' => '/var/vmail',
		'maildir' => $maildir,
		'maildir_format' => 'maildir',
		'quota' => 0,
		'postfix' => 'y',
		'access' => 'y',
	);
	$t->sql(
		"INSERT INTO sys_datalog (server_id, dbtable, dbidx, action, tstamp, user, data, status, error, session_id) VALUES (1, 'mail_user', ?, 'i', ?, 'admin', ?, 'pending', '', '')",
		'mailuser_id:' . $mailUserId,
		$now,
		serialize(array('new' => $muRow, 'old' => array()))
	);

	// Cleanup registered before running daemon
	$t->cleanup(function () use ($t, $mailUserId, $mailDomainId, $maildir, $domain) {
		$t->sql('DELETE FROM mail_user WHERE mailuser_id = ?', $mailUserId);
		$t->sql('DELETE FROM mail_domain WHERE domain_id = ?', $mailDomainId);
		$t->sh('rm -rf ' . escapeshellarg('/var/vmail/' . $domain));
	});

	// 3. Execute real server.sh daemon and verify Maildir created on disk + datalog processed
	$t->processDatalog();

	$t->assertTrue(is_dir($maildir), "server.sh provisioned Maildir {$maildir} from RivoCP sys_datalog");
});

test('server.sh daemon executes RivoCP-formatted sys_datalog entries for DNS (BIND9)', function (TestContext $t) {
	$domain = $t->uid('rivodns') . '.test';
	$origin = $domain . '.';
	$serial = (int) (date('Ymd') . '01');
	$now = time();

	$t->sql(
		"INSERT INTO dns_soa (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, origin, ns, mbox, serial, refresh, retry, expire, minimum, ttl, active) VALUES (1, 1, 'riud', 'riud', '', 1, ?, ?, ?, ?, 7200, 540, 604800, 3600, 3600, 'Y')",
		$origin,
		'ns1.' . $origin,
		'dns.' . $origin,
		$serial
	);
	$zoneId = (int) $t->sqlValue('SELECT id FROM dns_soa WHERE origin = ?', $origin);
	$t->assertTrue($zoneId > 0, 'dns_soa inserted');

	$t->sql(
		"INSERT INTO dns_rr (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, zone, name, type, data, aux, ttl, active) VALUES (1, 1, 'riud', 'riud', '', 1, ?, ?, 'NS', ?, 0, 3600, 'Y')",
		$zoneId,
		$origin,
		'ns1.' . $origin
	);
	$t->sql(
		"INSERT INTO dns_rr (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, zone, name, type, data, aux, ttl, active) VALUES (1, 1, 'riud', 'riud', '', 1, ?, ?, 'A', '192.0.2.99', 0, 3600, 'Y')",
		$zoneId,
		'ns1.' . $origin
	);
	$t->sql(
		"INSERT INTO dns_rr (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, zone, name, type, data, aux, ttl, active) VALUES (1, 1, 'riud', 'riud', '', 1, ?, ?, 'A', '192.0.2.99', 0, 3600, 'Y')",
		$zoneId,
		$origin
	);

	$soaRow = array('id' => $zoneId, 'server_id' => 1, 'origin' => $origin, 'ns' => 'ns1.' . $origin, 'mbox' => 'dns.' . $origin, 'serial' => $serial, 'refresh' => 7200, 'retry' => 540, 'expire' => 604800, 'minimum' => 3600, 'ttl' => 3600, 'active' => 'Y');
	$t->sql(
		"INSERT INTO sys_datalog (server_id, dbtable, dbidx, action, tstamp, user, data, status, error, session_id) VALUES (1, 'dns_soa', ?, 'i', ?, 'admin', ?, 'pending', '', '')",
		'id:' . $zoneId,
		$now,
		serialize(array('new' => $soaRow, 'old' => array()))
	);

	$t->cleanup(function () use ($t, $zoneId, $domain) {
		$t->sql('DELETE FROM dns_rr WHERE zone = ?', $zoneId);
		$t->sql('DELETE FROM dns_soa WHERE id = ?', $zoneId);
		$t->sh('rm -f ' . escapeshellarg('/etc/bind/pri.' . $domain) . ' ' . escapeshellarg('/etc/bind/pri.' . $domain . '.err'));
	});

	$t->processDatalog();

	$t->assertTrue(is_file('/etc/bind/pri.' . $domain), "server.sh wrote BIND9 zone file /etc/bind/pri.{$domain}");
});

test('server.sh daemon executes RivoCP-formatted web_domain entry and Apache2 + PHP-FPM serves it', function (TestContext $t) {
	$domain = $t->uid('rivoweb') . '.test';
	$now = time();

	$t->sql(
		"INSERT INTO web_domain (sys_userid, sys_groupid, sys_perm_user, sys_perm_group, sys_perm_other, server_id, ip_address, ipv6_address, domain, type, parent_domain_id, vhost_type, hd_quota, traffic_quota, php, pm, pm_max_children, pm_process_idle_timeout, pm_max_requests, stats_type, allow_override, active, added_date, added_by) VALUES (1, 1, 'riud', 'riud', '', 1, '*', '', ?, 'vhost', 0, 'name', -1, -1, 'php-fpm', 'ondemand', 10, 10, 0, 'goaccess', 'All', 'y', CURDATE(), 'admin')",
		$domain
	);
	$domainId = (int) $t->sqlValue('SELECT domain_id FROM web_domain WHERE domain = ?', $domain);
	$t->assertTrue($domainId > 0, 'web_domain inserted');

	$sysUser = 'web' . $domainId;
	$sysGroup = 'client0';
	$docRoot = '/var/www/clients/client0/web' . $domainId;

	$t->sql(
		'UPDATE web_domain SET system_user = ?, system_group = ?, document_root = ? WHERE domain_id = ?',
		$sysUser,
		$sysGroup,
		$docRoot,
		$domainId
	);

	$row = $t->sqlRow('SELECT * FROM web_domain WHERE domain_id = ?', $domainId);
	$t->sql(
		"INSERT INTO sys_datalog (server_id, dbtable, dbidx, action, tstamp, user, data, status, error, session_id) VALUES (1, 'web_domain', ?, 'i', ?, 'admin', ?, 'pending', '', '')",
		'domain_id:' . $domainId,
		$now,
		serialize(array('new' => $row, 'old' => array()))
	);

	$t->cleanup(function () use ($t, $domainId, $row, $now) {
		$t->sql('DELETE FROM web_domain WHERE domain_id = ?', $domainId);
		$t->sql(
			"INSERT INTO sys_datalog (server_id, dbtable, dbidx, action, tstamp, user, data, status, error, session_id) VALUES (1, 'web_domain', ?, 'd', ?, 'admin', ?, 'pending', '', '')",
			'domain_id:' . $domainId,
			$now + 1,
			serialize(array('new' => array(), 'old' => $row))
		);
		$t->processDatalog();
	});

	$t->processDatalog();

	$vhostFile = '/etc/apache2/sites-enabled/100-' . $domain . '.vhost';
	$t->assertTrue(is_file($vhostFile), "Apache2 vhost {$vhostFile} written by server.sh");
	$t->assertTrue(is_dir($docRoot . '/web'), "Document root {$docRoot}/web created");

	// Drop a live PHP probe and verify Apache2 + PHP-FPM executes it under web<id>
	$probe = $docRoot . '/web/rivocp-probe.php';
	file_put_contents($probe, '<?php echo "RIVOCP_OK:" . posix_getpwuid(posix_geteuid())["name"] . ":" . PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;');
	@chown($probe, $sysUser);
	@chgrp($probe, $sysGroup);

	$out = trim($t->shOk('curl -fsS -H ' . escapeshellarg('Host: ' . $domain) . ' http://127.0.0.1/rivocp-probe.php'));
	$t->assertContains('RIVOCP_OK:' . $sysUser . ':8.', $out, "Live HTTP PHP 8.x response ({$out})");
});
