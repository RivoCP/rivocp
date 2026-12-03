<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use App\Models\ServerPhp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Services\PhpVersionAutoConfigService;
use Tests\TestCase;

class PhpVersionAutoConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::dropIfExists('personal_access_tokens');
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('sys_user');
        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username')->unique();
            $table->string('passwort');
            $table->string('typ')->default('user');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups')->default('1');
            $table->string('language')->default('en');
        });

        Schema::dropIfExists('server');
        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name')->default('web1.example.test');
            $table->integer('web_server')->default(1);
            $table->longText('config')->nullable();
        });

        Schema::dropIfExists('sys_group');
        Schema::create('sys_group', function (Blueprint $table) {
            $table->increments('groupid');
            $table->string('name')->default('admin');
            $table->integer('client_id')->default(0);
        });

        Schema::dropIfExists('sys_datalog');
        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(0);
            $table->string('dbtable')->default('');
            $table->string('dbidx')->default('');
            $table->string('action')->default('');
            $table->string('status')->default('pending');
            $table->integer('tstamp')->default(0);
            $table->string('user')->default('');
            $table->longText('data')->nullable();
            $table->text('error')->nullable();
            $table->string('session_id')->default('');
        });

        Schema::dropIfExists('server_php');
        Schema::create('server_php', function (Blueprint $table) {
            $table->increments('server_php_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
            $table->integer('server_id')->default(1);
            $table->integer('client_id')->default(0);
            $table->string('name')->default('');
            $table->string('php_fastcgi_binary')->default('');
            $table->string('php_fastcgi_ini_dir')->default('');
            $table->string('php_fpm_init_script')->default('');
            $table->string('php_fpm_ini_dir')->default('');
            $table->string('php_fpm_pool_dir')->default('');
            $table->string('php_fpm_socket_dir')->default('');
            $table->string('php_cli_binary')->default('');
            $table->string('php_jk_section')->default('');
            $table->string('active')->default('y');
            $table->integer('sortprio')->default(100);
        });

        Schema::dropIfExists('web_domain');
        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
            $table->integer('server_id')->default(1);
            $table->string('domain')->default('');
            $table->string('type')->default('vhost');
            $table->string('vhost_type')->default('name');
            $table->string('ip_address')->default('*');
            $table->string('ipv6_address')->default('');
            $table->string('document_root')->default('');
            $table->string('system_user')->default('');
            $table->string('system_group')->default('');
            $table->string('php')->default('php-fpm');
            $table->integer('server_php_id')->default(0);
            $table->string('pm')->default('ondemand');
            $table->integer('pm_max_children')->default(10);
            $table->integer('pm_process_idle_timeout')->default(10);
            $table->integer('pm_max_requests')->default(0);
            $table->integer('hd_quota')->default(-1);
            $table->integer('traffic_quota')->default(-1);
            $table->string('stats_type')->default('goaccess');
            $table->string('allow_override')->default('All');
            $table->string('ssl')->default('n');
            $table->string('ssl_letsencrypt')->default('n');
            $table->string('active')->default('y');
            $table->string('added_date')->default('');
            $table->string('added_by')->default('');
        });
    }

    public function test_auto_detect_scans_debian_and_rhel_layouts_idempotently(): void
    {
        $tmpRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rivocp_php_scan_' . uniqid();
        @mkdir($tmpRoot . '/etc/php/8.5/fpm/pool.d', 0777, true);
        @mkdir($tmpRoot . '/etc/php/8.2/fpm/pool.d', 0777, true);
        @mkdir($tmpRoot . '/var/lib/php8.5-fpm', 0777, true);
        @mkdir($tmpRoot . '/run/php', 0777, true);
        @mkdir($tmpRoot . '/etc/opt/remi/php84/php-fpm.d', 0777, true);

        try {
            $service = app(PhpVersionAutoConfigService::class);
            $first = $service->autoDetectAndSync(1, $tmpRoot);

            $this->assertSame(3, $first['detected']);
            $this->assertSame(3, $first['created']);
            $this->assertSame(0, $first['updated']);
            $this->assertSame(['PHP 8.5', 'PHP 8.4', 'PHP 8.2'], $first['versions']);

            $php85 = ServerPhp::query()->where('server_id', 1)->where('name', 'PHP 8.5')->firstOrFail();
            $this->assertSame('/etc/php/8.5/fpm/pool.d', $php85->php_fpm_pool_dir);
            $this->assertSame('/var/lib/php8.5-fpm', $php85->php_fpm_socket_dir);
            $this->assertSame('/usr/bin/php8.5', $php85->php_cli_binary);

            $php82 = ServerPhp::query()->where('server_id', 1)->where('name', 'PHP 8.2')->firstOrFail();
            $this->assertSame('/run/php', $php82->php_fpm_socket_dir);

            $php84 = ServerPhp::query()->where('server_id', 1)->where('name', 'PHP 8.4')->firstOrFail();
            $this->assertSame('/etc/opt/remi/php84/php-fpm.d', $php84->php_fpm_pool_dir);
            $this->assertSame('php84-php-fpm', $php84->php_fpm_init_script);

            // Second run must be idempotent (0 created, 3 updated)
            $second = $service->autoDetectAndSync(1, $tmpRoot);
            $this->assertSame(0, $second['created']);
            $this->assertSame(3, $second['updated']);
            $this->assertSame(3, ServerPhp::query()->where('server_id', 1)->count());
        } finally {
            $this->removeDir($tmpRoot);
        }
    }

    public function test_api_auto_configure_enforces_admin_rbac_and_switches_domain_php(): void
    {
        $admin = IspconfigUser::forceCreate([
            'username' => 'admin',
            'passwort' => 'x',
            'typ' => 'admin',
            'active' => 1,
            'default_group' => 1,
            'groups' => '1',
        ]);
        $client = IspconfigUser::forceCreate([
            'username' => 'client1',
            'passwort' => 'x',
            'typ' => 'user',
            'active' => 1,
            'client_id' => 1,
            'default_group' => 2,
            'groups' => '2',
        ]);

        $adminToken = $admin->createToken('test')->plainTextToken;
        $clientToken = $client->createToken('test')->plainTextToken;

        // Non-admin must be blocked from auto-configuring server PHP versions
        $this->withToken($clientToken)
            ->postJson('/api/v1/web/php-versions/auto-configure', [
                'server_id' => 1,
                'mode' => 'presets',
                'versions' => ['8.5', '8.4'],
            ])
            ->assertForbidden();

        // Admin auto-configures PHP 8.5 & 8.4 on web node 1 without typing a single path
        $this->app['auth']->forgetGuards();
        $res = $this->withToken($adminToken)
            ->postJson('/api/v1/web/php-versions/auto-configure', [
                'server_id' => 1,
                'mode' => 'presets',
                'os_family' => 'debian',
                'versions' => ['8.5', '8.4'],
            ])
            ->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.versions', ['PHP 8.5', 'PHP 8.4']);

        $this->assertStringContainsString('php8.5-fpm', (string) $res->json('data.install_command'));

        // List filtered by server_id=1
        $list = $this->withToken($adminToken)
            ->getJson('/api/v1/web/php-versions?server_id=1')
            ->assertOk();
        $this->assertCount(2, $list->json('data'));
        $php85Id = (int) $list->json('data.0.server_php_id');

        // Create domain with PHP 8.5 and switch via PUT
        $domainRes = $this->withToken($adminToken)
            ->postJson('/api/v1/web/domains', [
                'server_id' => 1,
                'domain' => 'auto-php.example.test',
                'php' => 'php-fpm',
                'server_php_id' => $php85Id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.server_php_id', $php85Id);

        $domainId = (int) $domainRes->json('data.domain_id');
        $php84Id = (int) $list->json('data.1.server_php_id');

        $this->withToken($adminToken)
            ->putJson("/api/v1/web/domains/{$domainId}", [
                'server_php_id' => $php84Id,
            ])
            ->assertOk()
            ->assertJsonPath('data.server_php_id', $php84Id);
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
