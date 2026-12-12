<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Migrator\Models\MigrationJob;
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
            ->expectsOutputToContain('"mailcow"')
            ->expectsOutputToContain('"stalwart"')
            ->expectsOutputToContain('"aapanel"')
            ->assertExitCode(0);
    }
}
