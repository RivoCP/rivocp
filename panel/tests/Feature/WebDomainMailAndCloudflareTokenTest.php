<?php

namespace Tests\Feature;

use App\Filament\Resources\WebDomains\Pages\CreateWebDomain;
use App\Models\MailDomain;
use App\Models\RivoUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use RivoCP\Dns\Support\CloudflareTokenLinkGenerator;
use Tests\TestCase;

class WebDomainMailAndCloudflareTokenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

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

        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name', 255);
            $table->integer('active')->default(1);
            $table->integer('mirror_server_id')->default(0);
            $table->integer('web_server')->default(1);
            $table->integer('mail_server')->default(1);
            $table->integer('dns_server')->default(0);
            $table->integer('file_server')->default(0);
            $table->integer('db_server')->default(0);
            $table->integer('firewall_server')->default(0);
        });

        Schema::create('server_php', function (Blueprint $table) {
            $table->increments('server_php_id');
            $table->integer('server_id')->default(1);
            $table->string('name', 255)->default('PHP 8.5');
            $table->string('active', 1)->default('y');
            $table->integer('sortprio')->default(0);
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
            $table->string('subdomain', 32)->default('www');
            $table->string('php', 32)->default('php-fpm');
            $table->integer('server_php_id')->default(0);
            $table->integer('hd_quota')->default(-1);
            $table->integer('traffic_quota')->default(-1);
            $table->string('active', 1)->default('y');
            $table->string('ssl', 1)->default('n');
            $table->string('ssl_letsencrypt', 1)->default('n');
            $table->string('rewrite_to_https', 1)->default('n');
            $table->string('enable_spdy', 1)->default('y');
            $table->string('redirect_type', 32)->nullable();
            $table->string('redirect_path', 255)->nullable();
            $table->string('stats_type', 32)->nullable();
            $table->text('apache_directives')->nullable();
            $table->text('nginx_directives')->nullable();
            $table->string('vhost_type', 32)->default('name');
            $table->string('ip_address', 64)->default('*');
            $table->string('ipv6_address', 64)->default('');
            $table->string('pm', 32)->default('ondemand');
            $table->integer('pm_max_children')->default(10);
            $table->integer('pm_process_idle_timeout')->default(10);
            $table->integer('pm_max_requests')->default(0);
            $table->string('allow_override', 64)->default('All');
            $table->string('added_date', 32)->nullable();
            $table->string('added_by', 64)->nullable();
            $table->string('system_user', 64)->nullable();
            $table->string('system_group', 64)->nullable();
            $table->string('document_root', 255)->nullable();
        });

        Schema::create('mail_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->string('domain', 255);
            $table->string('active', 1)->default('y');
            $table->string('dkim', 1)->default('y');
            $table->string('dkim_selector', 63)->default('default');
            $table->text('dkim_private')->nullable();
            $table->text('dkim_public')->nullable();
        });

        Schema::create('sys_group', function (Blueprint $table) {
            $table->increments('groupid');
            $table->string('name', 64)->default('admin');
            $table->integer('client_id')->default(0);
        });

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(1);
            $table->string('dbtable', 255);
            $table->string('dbidx', 255);
            $table->string('action', 1);
            $table->integer('tstamp')->default(0);
            $table->string('user', 255)->default('admin');
            $table->longText('data')->nullable();
            $table->string('status', 32)->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id', 128)->nullable();
        });
    }

    public function test_cloudflare_token_link_generator_builds_prefilled_dashboard_urls(): void
    {
        $url = CloudflareTokenLinkGenerator::buildUrl(
            ['zone_read', 'dns_edit', 'firewall_edit'],
            'RivoCP Production',
            'acc123',
            'all'
        );

        $this->assertStringStartsWith(CloudflareTokenLinkGenerator::DASHBOARD_BASE_URL . '?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('RivoCP Production', $query['name']);
        $this->assertSame('acc123', $query['accountId']);
        $this->assertSame('all', $query['zoneId']);

        $decoded = json_decode($query['permissionGroupKeys'], true);
        $this->assertSame([
            ['key' => 'zone', 'type' => 'read'],
            ['key' => 'dns', 'type' => 'edit'],
            ['key' => 'firewall_services', 'type' => 'edit'],
        ], $decoded);

        // Specific zone scope omits zoneId=all and empty selection falls back to defaults
        $specificUrl = CloudflareTokenLinkGenerator::buildUrl(['invalid'], '', '', 'specific');
        parse_str((string) parse_url($specificUrl, PHP_URL_QUERY), $specificQuery);
        $this->assertArrayNotHasKey('zoneId', $specificQuery);
        $this->assertSame('*', $specificQuery['accountId']);
        $this->assertSame('RivoCP DNS', $specificQuery['name']);
        $this->assertCount(2, json_decode($specificQuery['permissionGroupKeys'], true));
    }

    public function test_creating_web_domain_optionally_creates_mail_domain(): void
    {
        DB::table('server')->insert([
            'server_name' => 'web1.rivocp.test',
            'active' => 1,
            'web_server' => 1,
            'mail_server' => 1,
        ]);

        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();
        $this->actingAs($admin);

        // 1. With create_mail_domain = true -> MailDomain is created automatically
        Livewire::test(CreateWebDomain::class)
            ->fillForm([
                'server_id' => 1,
                'domain' => 'example-auto.test',
                'create_mail_domain' => true,
                'mail_server_id' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('web_domain', ['domain' => 'example-auto.test']);
        $this->assertDatabaseHas('mail_domain', [
            'domain' => 'example-auto.test',
            'server_id' => 1,
            'active' => 'y',
            'dkim' => 'y',
        ]);
        $createdMail = MailDomain::query()->where('domain', 'example-auto.test')->firstOrFail();
        $this->assertStringContainsString('BEGIN PUBLIC KEY', (string) $createdMail->dkim_public);
        $this->assertStringContainsString('PRIVATE KEY', (string) $createdMail->dkim_private);

        // 2. With create_mail_domain = false -> no MailDomain created
        Livewire::test(CreateWebDomain::class)
            ->fillForm([
                'server_id' => 1,
                'domain' => 'web-only.test',
                'create_mail_domain' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('web_domain', ['domain' => 'web-only.test']);
        $this->assertSame(0, MailDomain::query()->where('domain', 'web-only.test')->count());
    }
}
