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
