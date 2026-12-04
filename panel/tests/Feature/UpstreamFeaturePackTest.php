<?php

namespace Tests\Feature;

use App\Filament\Resources\BackupTargets\BackupTargetResource;
use App\Filament\Resources\ClusterMigrations\ClusterMigrationResource;
use App\Filament\Resources\MailAllowedSenders\MailAllowedSenderResource;
use App\Filament\Resources\MailServerHardenings\MailServerHardeningResource;
use App\Filament\Resources\ServerOperations\ServerOperationResource;
use App\Models\BackupTarget;
use App\Models\LoginToken;
use App\Models\MailServerHardening;
use App\Models\RivoUser;
use App\Models\WebDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Models\WebSiteProfile;
use RivoCP\Web\Services\WebVhostConfigGenerator;
use Tests\TestCase;

class UpstreamFeaturePackTest extends TestCase
{
    private RivoUser $admin;

    private RivoUser $client;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('sys_user');
        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username')->unique();
            $table->string('passwort');
            $table->string('typ')->default('user');
            $table->tinyInteger('active')->default(1);
            $table->integer('default_group')->default(1);
            $table->string('groups')->default('1');
            $table->string('language')->default('en');
            $table->string('otp_type')->default('none');
            $table->text('otp_data')->nullable();
        });

        Schema::dropIfExists('sys_datalog');
        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(1);
            $table->string('dbtable');
            $table->string('dbidx');
            $table->string('action', 1);
            $table->integer('tstamp')->default(0);
            $table->string('user')->default('admin');
            $table->longText('data')->nullable();
            $table->string('status')->default('ok');
            $table->text('error')->nullable();
            $table->string('session_id')->default('');
        });

        Schema::dropIfExists('sys_remoteaction');
        Schema::create('sys_remoteaction', function (Blueprint $table) {
            $table->increments('action_id');
            $table->integer('server_id')->default(1);
            $table->integer('tstamp')->default(0);
            $table->string('action_type');
            $table->text('action_param')->nullable();
            $table->string('action_state')->default('pending');
            $table->text('response')->nullable();
        });

        Schema::dropIfExists('rivo_server_operations');
        Schema::create('rivo_server_operations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->unique();
            $table->string('graceful_reload_web', 1)->default('y');
            $table->string('fpm_test_before_reload', 1)->default('y');
            $table->integer('cluster_cron_jitter_sec')->default(0);
            $table->string('unified_fpm_socket_dir', 1)->default('y');
            $table->string('harden_www_perms_0751', 1)->default('y');
            $table->integer('bind_rate_limit_rps')->default(15);
            $table->string('bind_recursion_local_only', 1)->default('y');
            $table->string('bind_dnssec_auto_policy', 1)->default('n');
            $table->string('cron_profiling_enabled', 1)->default('n');
            $table->text('disabled_monitor_crons')->nullable();
            $table->string('hide_docroot_for_clients', 1)->default('n');
        });

        Schema::dropIfExists('rivo_mail_server_hardening');
        Schema::create('rivo_mail_server_hardening', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->unique();
            $table->string('dovecot_zlib_enabled', 1)->default('n');
            $table->string('disable_plaintext_auth', 1)->default('y');
            $table->string('disable_smtp_auth_port25', 1)->default('y');
            $table->string('postfix_address_verify', 1)->default('n');
            $table->string('quota_notify_mailbox', 1)->default('y');
            $table->string('inherit_alias_spam_policy', 1)->default('y');
            $table->integer('dkim_auto_rotate_days')->default(0);
            $table->string('recursive_forwarding_cte', 1)->default('y');
            $table->string('mail_borg_backup_enabled', 1)->default('n');
        });

        Schema::dropIfExists('rivo_backup_targets');
        Schema::create('rivo_backup_targets', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(1);
            $table->string('name');
            $table->string('driver')->default('borg_remote');
            $table->string('repository_url');
            $table->text('ssh_key_encrypted')->nullable();
            $table->text('passphrase_encrypted')->nullable();
            $table->string('innodb_single_transaction', 1)->default('y');
            $table->string('async_execution', 1)->default('y');
            $table->string('mail_backup_enabled', 1)->default('n');
            $table->integer('retention_daily')->default(7);
            $table->integer('retention_weekly')->default(4);
            $table->integer('retention_monthly')->default(3);
            $table->string('active', 1)->default('y');
        });

        Schema::dropIfExists('rivo_cluster_migrations');
        Schema::create('rivo_cluster_migrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('resource_type');
            $table->integer('resource_id');
            $table->string('resource_label')->default('');
            $table->integer('source_server_id');
            $table->integer('target_server_id');
            $table->string('status')->default('queued');
            $table->integer('progress_percent')->default(0);
            $table->text('log_output')->nullable();
            $table->integer('requested_by')->default(1);
            $table->timestamps();
        });

        Schema::dropIfExists('rivo_login_tokens');
        Schema::create('rivo_login_tokens', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_user_id');
            $table->string('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->string('created_by')->default('cli');
            $table->dateTime('created_at')->useCurrent();
        });

        $this->admin = RivoUser::query()->forceCreate([
            'username' => 'admin',
            'passwort' => Hash::make('secret123'),
            'typ' => 'admin',
            'active' => 1,
            'default_group' => 1,
            'groups' => '1',
        ]);

        $this->client = RivoUser::query()->forceCreate([
            'username' => 'client1',
            'passwort' => Hash::make('secret123'),
            'typ' => 'user',
            'active' => 1,
            'default_group' => 2,
            'groups' => '2',
        ]);
    }

    public function test_web_vhost_generator_supports_modsecurity_force_http1_slowlog_and_security_txt(): void
    {
        $domain = new WebDomain([
            'domain' => 'shop.example.com',
            'document_root' => '/var/www/clients/client1/web10',
        ]);

        $profile = new WebSiteProfile([
            'web_stack' => 'nginx_apache_proxy',
            'docroot_subdir' => 'public',
            'http2_enabled' => 'y',
            'http3_quic_enabled' => 'y',
            'force_http1' => 'y',
            'modsecurity_enabled' => 'y',
            'modsecurity_crs_enabled' => 'y',
            'fpm_slowlog_enabled' => 'y',
            'fpm_slowlog_timeout' => '3s',
            'external_stats_dir' => 'y',
            'external_error_dir' => 'y',
            'security_txt_enabled' => 'y',
            'security_txt_content' => 'Contact: mailto:sec@example.com',
            'apache_backend_host' => '127.0.0.1',
            'apache_backend_port' => 8088,
        ]);

        $generated = app(WebVhostConfigGenerator::class)->generate($domain, $profile);

        $this->assertStringNotContainsString('http2 on;', $generated['nginx_config']);
        $this->assertStringNotContainsString('http3 on;', $generated['nginx_config']);
        $this->assertStringContainsString('modsecurity on;', $generated['nginx_config']);
        $this->assertStringContainsString('owasp-crs.conf', $generated['nginx_config']);
        $this->assertStringContainsString('location = /.well-known/security.txt', $generated['nginx_config']);
        $this->assertStringContainsString('location /stats/', $generated['nginx_config']);
        $this->assertStringContainsString('Protocols http/1.1', $generated['apache_config']);
        $this->assertStringContainsString('SecRuleEngine On', $generated['apache_config']);
        $this->assertStringContainsString('request_slowlog_timeout = 3s', $generated['fpm_pool_extra']);
        $this->assertSame('Contact: mailto:sec@example.com', $generated['security_txt']);
    }

    public function test_mail_hardening_and_backup_target_command_builders(): void
    {
        $hardening = new MailServerHardening([
            'server_id' => 3,
            'dovecot_zlib_enabled' => 'y',
            'disable_plaintext_auth' => 'y',
            'disable_smtp_auth_port25' => 'y',
            'postfix_address_verify' => 'y',
            'recursive_forwarding_cte' => 'y',
        ]);

        $snippets = MailServerHardeningResource::renderSnippets($hardening);
        $this->assertStringContainsString('auth_allow_cleartext = no', $snippets);
        $this->assertStringContainsString('zlib_save = gz', $snippets);
        $this->assertStringContainsString('reject_unverified_recipient', $snippets);
        $this->assertStringContainsString('WITH RECURSIVE fwd', $snippets);

        $target = BackupTarget::query()->create([
            'server_id' => 1,
            'name' => 'BorgBase EU',
            'driver' => 'borg_remote',
            'repository_url' => 'ssh://user@repo.borgbase.com/./repo',
            'passphrase_encrypted' => 'super-secret-pass',
            'innodb_single_transaction' => 'y',
            'mail_backup_enabled' => 'y',
            'retention_daily' => 14,
            'retention_weekly' => 4,
            'retention_monthly' => 6,
        ]);

        $cmds = BackupTargetResource::buildCommands($target);
        $this->assertStringContainsString('--single-transaction', $cmds);
        $this->assertStringContainsString('/var/vmail', $cmds);
        $this->assertStringContainsString('--keep-daily=14', $cmds);
        $this->assertStringContainsString('borg compact', $cmds);
        $this->assertArrayNotHasKey('passphrase_encrypted', $target->toArray());
    }

    public function test_cli_one_time_login_link_works_once_then_rejects(): void
    {
        $exit = Artisan::call('rivocp:user-login', ['username' => 'admin', '--ttl' => 10]);
        $this->assertSame(0, $exit);

        $output = Artisan::output();
        $this->assertMatchesRegularExpression('#/admin/login/token/([a-f0-9]{64})#', $output);
        preg_match('#/admin/login/token/([a-f0-9]{64})#', $output, $m);
        $token = $m[1];

        $this->assertSame(1, LoginToken::query()->count());

        $first = $this->get("/admin/login/token/{$token}");
        $first->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);

        // Second attempt must fail (single-use)
        auth()->logout();
        $second = $this->get("/admin/login/token/{$token}");
        $second->assertForbidden();
    }

    public function test_operations_openapi_endpoints_enforce_admin_rbac_and_queue_migrations(): void
    {
        $this->actingAs($this->client, 'sanctum')
            ->getJson('/api/v1/operations/servers')
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/operations/servers/2', [
                'graceful_reload_web' => 'y',
                'cluster_cron_jitter_sec' => 5,
                'bind_rate_limit_rps' => 20,
                'bind_dnssec_auto_policy' => 'y',
                'disabled_monitor_crons' => ['100-monitor_database_size'],
            ])
            ->assertOk()
            ->assertJsonPath('data.cluster_cron_jitter_sec', 5)
            ->assertJsonPath('data.bind_dnssec_auto_policy', 'y');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/operations/migrations', [
                'resource_type' => 'web_domain',
                'resource_id' => 42,
                'resource_label' => 'example.com',
                'source_server_id' => 1,
                'target_server_id' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'queued');

        $this->assertDatabaseHas('sys_remoteaction', [
            'server_id' => 2,
            'action_type' => 'rivo_cluster_migrate',
            'action_state' => 'pending',
        ]);
    }

    public function test_new_filament_resources_are_admin_gated(): void
    {
        $this->actingAs($this->client);
        $this->assertFalse(ServerOperationResource::canAccess());
        $this->assertFalse(MailServerHardeningResource::canAccess());
        $this->assertFalse(BackupTargetResource::canAccess());
        $this->assertFalse(ClusterMigrationResource::canAccess());

        $this->actingAs($this->admin);
        $this->assertTrue(ServerOperationResource::canAccess());
        $this->assertTrue(MailServerHardeningResource::canAccess());
        $this->assertTrue(BackupTargetResource::canAccess());
        $this->assertTrue(ClusterMigrationResource::canAccess());
        $this->assertTrue(MailAllowedSenderResource::canAccess());
    }
}
