<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Migrator\Models\MigrationJob;
use RivoCP\Migrator\Services\AaPanelMailImporter;
use RivoCP\Migrator\Services\BackupArchiveAnalyzer;
use Tests\TestCase;

class OneClickMigratorTest extends TestCase
{
    public function test_all_open_source_panels_aapanel_mailcow_and_stalwart_adapters_are_registered(): void
    {
        $adapters = BackupArchiveAnalyzer::adapters();

        foreach ([
            'auto_detect',
            'ispconfig3',
            'hestiacp',
            'cyberpanel',
            'froxlor',
            'cloudpanel',
            'virtualmin',
            'keyhelp',
            'aapanel',
            'mailcow',
            'stalwart',
            'rivocp_export',
            'generic_archive',
        ] as $expected) {
            $this->assertArrayHasKey($expected, $adapters, "Missing adapter: {$expected}");
        }

        // Verified API-capable adapters
        foreach (['ispconfig3', 'hestiacp', 'cyberpanel', 'froxlor', 'virtualmin', 'keyhelp', 'aapanel', 'mailcow', 'stalwart'] as $apiAdapter) {
            $this->assertTrue($adapters[$apiAdapter]['supports_api'], "{$apiAdapter} should support official API");
        }

        // CloudPanel has no public REST API (SSH + clpctl/SQLite)
        $this->assertFalse($adapters['cloudpanel']['supports_api']);

        // Mail-only servers disable web/db/dns by default
        $this->assertTrue($adapters['mailcow']['capabilities']['mail']);
        $this->assertFalse($adapters['mailcow']['capabilities']['web']);
        $this->assertTrue($adapters['stalwart']['capabilities']['mail']);
        $this->assertFalse($adapters['stalwart']['capabilities']['web']);

        // aaPanel supports both Web & Mail (mail_sys)
        $this->assertTrue($adapters['aapanel']['capabilities']['web']);
        $this->assertTrue($adapters['aapanel']['capabilities']['mail']);
        $this->assertTrue($adapters['aapanel']['capabilities']['db']);
    }

    public function test_security_validators_block_traversal_ssrf_and_shell_injection(): void
    {
        $this->assertTrue(BackupArchiveAnalyzer::isSafeSourcePath('/var/backup/export.tar.gz'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeSourcePath('/var/backup/../etc/passwd'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeSourcePath('/tmp/test;rm -rf /'));

        $this->assertTrue(BackupArchiveAnalyzer::isSafeRemoteHost('old-panel.example.org'));
        $this->assertTrue(BackupArchiveAnalyzer::isSafeRemoteHost('198.51.100.10'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeRemoteHost('169.254.169.254'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeRemoteHost('host;whoami'));

        $this->assertTrue(BackupArchiveAnalyzer::isSafeApiUrl('https://mail.example.org'));
        $this->assertTrue(BackupArchiveAnalyzer::isSafeApiUrl('https://panel.example.org:8888'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeApiUrl('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse(BackupArchiveAnalyzer::isSafeApiUrl('file:///etc/passwd'));
    }

    public function test_migration_job_encrypts_and_hides_secrets(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Schema::clearResolvedInstances();

        Schema::create('rivo_migration_jobs', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('source_format', 64);
            $t->string('connection_mode', 24)->default('api');
            $t->string('source_path', 255)->default('/');
            $t->string('source_host', 255)->nullable();
            $t->unsignedSmallInteger('source_port')->default(22);
            $t->string('source_user', 128)->nullable();
            $t->string('source_auth_type', 24)->default('api_token');
            $t->text('source_secret_encrypted')->nullable();
            $t->string('source_api_url', 255)->nullable();
            $t->boolean('dry_run')->default(true);
            $t->boolean('import_web')->default(true);
            $t->boolean('import_db')->default(true);
            $t->boolean('import_mail')->default(true);
            $t->boolean('import_dns')->default(true);
            $t->boolean('import_ssl_dkim')->default(true);
            $t->text('plan_json')->nullable();
            $t->string('status', 24)->default('queued');
            $t->string('detected_panel', 64)->nullable();
            $t->unsignedTinyInteger('progress_percent')->default(0);
            $t->text('summary')->nullable();
            $t->text('log_output')->nullable();
            $t->string('created_by', 64)->default('admin');
            $t->timestamps();
        });

        $job = new MigrationJob([
            'server_id' => 1,
            'source_format' => 'mailcow',
            'connection_mode' => 'api',
            'source_api_url' => 'https://mail.example.org',
            'status' => 'queued',
        ]);
        $job->setPlainSecret('MC-SUPER-SECRET-KEY');
        $job->save();

        $fresh = $job->fresh();
        $this->assertArrayNotHasKey('source_secret_encrypted', $fresh->toArray());
        $this->assertSame('MC-SUPER-SECRET-KEY', $fresh->getDecryptedSecret());
    }

    public function test_cli_migrate_adapters_and_run_work(): void
    {
        $this->artisan('rivocp:cli', ['action' => 'migrate:adapters', '--json' => true])
            ->expectsOutputToContain('"aapanel_mail_backup"')
            ->expectsOutputToContain('"mailcow"')
            ->expectsOutputToContain('"stalwart"')
            ->expectsOutputToContain('"aapanel"')
            ->assertExitCode(0);
    }

    public function test_aapanel_mail_importer_imports_domains_mailboxes_hashes_aliases_and_dkim(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Schema::clearResolvedInstances();

        Schema::create('server', function (Blueprint $t) {
            $t->increments('server_id');
            $t->string('server_name', 255)->default('mail.test');
            $t->text('config')->nullable();
        });
        DB::table('server')->insert(['server_id' => 1, 'server_name' => 'mail.test', 'config' => '']);

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->integer('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 4);
            $t->integer('tstamp')->default(0);
            $t->string('user', 64)->default('admin');
            $t->text('data')->nullable();
            $t->string('status', 16)->default('pending');
            $t->text('error')->nullable();
            $t->string('session_id', 64)->nullable();
        });

        Schema::create('mail_domain', function (Blueprint $t) {
            $t->increments('domain_id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('domain', 255);
            $t->string('active', 1)->default('y');
            $t->string('dkim', 1)->default('n');
            $t->string('dkim_selector', 63)->default('default');
            $t->text('dkim_private')->nullable();
            $t->text('dkim_public')->nullable();
        });

        Schema::create('mail_user', function (Blueprint $t) {
            $t->increments('mailuser_id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('email', 255);
            $t->string('login', 255);
            $t->string('password', 255)->default('');
            $t->string('name', 255)->default('');
            $t->integer('uid')->default(5000);
            $t->integer('gid')->default(5000);
            $t->string('maildir', 255)->default('');
            $t->string('maildir_format', 32)->default('maildir');
            $t->string('homedir', 255)->default('/var/vmail');
            $t->bigInteger('quota')->default(0);
            $t->string('postfix', 1)->default('y');
            $t->string('access', 1)->default('y');
            $t->string('move_junk', 1)->default('y');
            $t->string('disableimap', 1)->default('n');
            $t->string('disablepop3', 1)->default('n');
            $t->string('disablesmtp', 1)->default('n');
            $t->string('autoresponder', 1)->default('n');
        });

        Schema::create('mail_forwarding', function (Blueprint $t) {
            $t->increments('forwarding_id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('source', 255);
            $t->text('destination');
            $t->string('type', 32)->default('alias');
            $t->string('active', 1)->default('y');
        });

        $tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rivocp-aapanel-test-'.uniqid();
        mkdir($tmpDir, 0755, true);
        try {
            file_put_contents($tmpDir.DIRECTORY_SEPARATOR.'manifest.json', json_encode([
                'domains' => [['domain' => 'mailtest.org', 'active' => true, 'quota' => 0]],
                'mailboxes' => [[
                    'email' => 'alice@mailtest.org',
                    'local_part' => 'alice',
                    'domain' => 'mailtest.org',
                    'password' => '{MD5-CRYPT}$1$testsalt$hashedvalue',
                    'name' => 'Alice Example',
                    'quota' => 1073741824,
                    'active' => true,
                ]],
                'aliases' => [[
                    'source' => 'info@mailtest.org',
                    'destination' => 'alice@mailtest.org',
                    'domain' => 'mailtest.org',
                    'active' => true,
                ]],
                'alias_domains' => [[
                    'source_domain' => 'mailtest.de',
                    'target_domain' => 'mailtest.org',
                    'active' => true,
                ]],
                'dkim' => [
                    'mailtest.org' => [
                        'selector' => 'default',
                        'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nTESTKEY\n-----END RSA PRIVATE KEY-----",
                        'public_txt' => 'v=DKIM1; k=rsa; p=TESTPUB',
                    ],
                ],
            ]));

            $res = AaPanelMailImporter::import($tmpDir, 1, false, true);
            $this->assertSame(1, $res['domains_created']);
            $this->assertSame(1, $res['mailboxes_created']);
            $this->assertSame(2, $res['aliases_created']);
            $this->assertSame(1, $res['dkim_imported']);

            $user = DB::table('mail_user')->where('email', 'alice@mailtest.org')->first();
            $this->assertNotNull($user);
            $this->assertSame('{MD5-CRYPT}$1$testsalt$hashedvalue', $user->password);
            $this->assertSame('/var/vmail/mailtest.org/alice', $user->maildir);

            $domain = DB::table('mail_domain')->where('domain', 'mailtest.org')->first();
            $this->assertSame('y', $domain->dkim);
            $this->assertStringContainsString('TESTKEY', (string) $domain->dkim_private);
        } finally {
            @unlink($tmpDir.DIRECTORY_SEPARATOR.'manifest.json');
            @rmdir($tmpDir);
        }
    }
}
