<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use App\Models\WebDomain;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;
use Tests\TestCase;

class WebProxyModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(0);
            $table->string('dbtable', 64);
            $table->string('dbidx', 255);
            $table->char('action', 1);
            $table->integer('tstamp');
            $table->string('user', 64);
            $table->text('data');
            $table->string('status', 16)->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id', 64)->default('');
        });

        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username', 64);
            $table->string('passwort', 255)->default('');
            $table->string('typ', 16)->default('admin');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups', 255)->default('1');
            $table->string('language', 8)->default('en');
        });

        Schema::create('sys_group', function (Blueprint $table) {
            $table->increments('groupid');
            $table->string('name', 64)->default('client1');
            $table->integer('client_id')->default(1);
        });

        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name', 255)->default('web1.rivocp.test');
            $table->text('config')->nullable();
        });

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->string('type', 32)->default('vhost');
            $table->string('vhost_type', 32)->default('name');
            $table->string('ip_address', 39)->default('*');
            $table->string('ipv6_address', 255)->default('');
            $table->string('document_root', 255)->nullable();
            $table->string('system_user', 255)->nullable();
            $table->string('system_group', 255)->nullable();
            $table->string('php', 32)->default('php-fpm');
            $table->string('pm', 32)->default('ondemand');
            $table->integer('pm_max_children')->default(10);
            $table->integer('pm_process_idle_timeout')->default(10);
            $table->integer('pm_max_requests')->default(0);
            $table->integer('hd_quota')->default(-1);
            $table->integer('traffic_quota')->default(-1);
            $table->string('stats_type', 32)->default('goaccess');
            $table->string('allow_override', 64)->default('All');
            $table->char('active', 1)->default('y');
            $table->date('added_date')->nullable();
            $table->string('added_by', 64)->nullable();
        });

        Schema::create('rivo_certificates', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->char('bind_web', 1)->default('y');
            $table->string('fullchain_path', 255)->nullable();
            $table->string('key_path', 255)->nullable();
        });

        Schema::create('rivo_web_site_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('web_domain_id');
            $table->string('web_stack', 32)->default('nginx_apache_proxy');
            $table->integer('certificate_id')->nullable();
            $table->string('docroot_subdir', 128)->default('');
            $table->char('http2_enabled', 1)->default('y');
            $table->char('http3_quic_enabled', 1)->default('n');
            $table->char('brotli_enabled', 1)->default('y');
            $table->char('static_cache_enabled', 1)->default('y');
            $table->string('static_cache_ttl', 16)->default('30d');
            $table->string('apache_backend_host', 128)->default('127.0.0.1');
            $table->integer('apache_backend_port')->default(8088);
            $table->string('upstream_url', 255)->nullable();
            $table->char('websocket_enabled', 1)->default('n');
            $table->char('hsts_enabled', 1)->default('y');
            $table->char('security_headers_enabled', 1)->default('y');
        });
    }

    public function test_nginx_apache_proxy_and_app_proxy_profiles_and_vhost_generation(): void
    {
        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        DB::table('sys_group')->insert(['groupid' => 1, 'name' => 'client1', 'client_id' => 1]);
        DB::table('server')->insert(['server_id' => 1, 'server_name' => 'web1.rivocp.test']);

        $cert = Certificate::create([
            'server_id' => 1,
            'domain' => 'shop.rivocp.test',
            'bind_web' => 'y',
            'fullchain_path' => '/etc/rivocp/certs/shop.rivocp.test/fullchain.pem',
            'key_path' => '/etc/rivocp/certs/shop.rivocp.test/privkey.pem',
        ]);

        $web = WebDomain::create(['server_id' => 1, 'domain' => 'shop.rivocp.test']);
        $web->refresh();

        // 1. Configure NGINX -> Apache2 Reverse Proxy with HTTP/3 QUIC, /public docroot & linked Certificate
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/web/domains/{$web->domain_id}/profile", [
                'web_stack' => 'nginx_apache_proxy',
                'certificate_id' => $cert->id,
                'docroot_subdir' => 'public',
                'http2_enabled' => 'y',
                'http3_quic_enabled' => 'y',
                'static_cache_enabled' => 'y',
                'apache_backend_host' => '127.0.0.1',
                'apache_backend_port' => 8088,
            ])
            ->assertOk()
            ->assertJsonPath('data.web_stack', 'nginx_apache_proxy');

        $preview = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/web/domains/{$web->domain_id}/vhost-preview")
            ->assertOk()
            ->json('data');

        $this->assertStringEndsWith('/web/public', $preview['web_root']);
        $this->assertStringContainsString('proxy_pass http://127.0.0.1:8088;', $preview['nginx_config']);
        $this->assertStringContainsString('listen 443 quic;', $preview['nginx_config']);
        $this->assertStringContainsString('http3 on;', $preview['nginx_config']);
        $this->assertStringContainsString('quic_retry on;', $preview['nginx_config']);
        $this->assertStringContainsString('/etc/rivocp/certs/shop.rivocp.test/fullchain.pem', $preview['nginx_config']);
        $this->assertStringContainsString('RemoteIPHeader X-Forwarded-For', $preview['apache_config']);
        $this->assertStringContainsString('<VirtualHost 127.0.0.1:8088>', $preview['apache_config']);

        // 2. Switch to App Reverse Proxy (Node.js / WebSockets + HTTP/3 QUIC)
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/web/domains/{$web->domain_id}/profile", [
                'web_stack' => 'app_proxy',
                'upstream_url' => 'http://127.0.0.1:3000',
                'websocket_enabled' => 'y',
                'http3_quic_enabled' => 'y',
            ])
            ->assertOk();

        $appPreview = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/web/domains/{$web->domain_id}/vhost-preview")
            ->assertOk()
            ->json('data');

        $this->assertStringContainsString('proxy_pass http://127.0.0.1:3000;', $appPreview['nginx_config']);
        $this->assertStringContainsString('proxy_set_header Upgrade $http_upgrade;', $appPreview['nginx_config']);
        $this->assertStringContainsString('http3 on;', $appPreview['nginx_config']);
        $this->assertNull($appPreview['apache_config']);

        // 3. Switch to Pure NGINX + PHP-FPM with HTTP/3 QUIC
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/web/domains/{$web->domain_id}/profile", [
                'web_stack' => 'nginx',
                'http3_quic_enabled' => 'y',
            ])
            ->assertOk();

        $nginxPreview = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/web/domains/{$web->domain_id}/vhost-preview")
            ->assertOk()
            ->json('data');

        $this->assertStringContainsString('listen 443 quic;', $nginxPreview['nginx_config']);
        $this->assertStringContainsString('http3 on;', $nginxPreview['nginx_config']);
        $this->assertStringContainsString('Alt-Svc', $nginxPreview['nginx_config']);

        // 3. Verify OpenAPI 3.1 spec exposes new Web Profile & Vhost Preview endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/web/domains/{id}/profile', $spec['paths']);
        $this->assertArrayHasKey('/v1/web/domains/{id}/vhost-preview', $spec['paths']);
    }
}
