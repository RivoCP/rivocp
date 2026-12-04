<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use App\Models\WebDatabase;
use App\Models\WebDomain;
use App\Services\ModuleRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use RivoCP\FileManager\Models\FileManagerInstance;
use RivoCP\FileManager\Models\FileManagerSsoToken;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminInstance;
use RivoCP\PhpMyAdmin\Models\PhpMyAdminSsoToken;
use Tests\TestCase;

class PhpMyAdminFileManagerAndExtensionStoreTest extends TestCase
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
            $table->string('typ', 16)->default('user');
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
            $table->integer('web_server')->default(1);
            $table->integer('db_server')->default(1);
            $table->integer('file_server')->default(1);
            $table->integer('mail_server')->default(1);
            $table->integer('dns_server')->default(1);
            $table->integer('firewall_server')->default(1);
        });

        DB::table('server')->insert([
            'server_id' => 1,
            'server_name' => 'node1.rivocp.test',
            'active' => 1,
            'web_server' => 1,
            'db_server' => 1,
            'file_server' => 1,
            'mail_server' => 1,
            'dns_server' => 1,
            'firewall_server' => 1,
        ]);

        Schema::create('rivo_installed_extensions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('extension_id', 64);
            $table->unsignedInteger('server_id')->default(1);
            $table->string('status', 24)->default('installed');
            $table->string('version', 32)->default('1.0.0');
            $table->text('config_json')->nullable();
            $table->unsignedInteger('installed_by')->nullable();
            $table->dateTime('installed_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('rivo_phpmyadmin_instances', function (Blueprint $table) {
            $table->increments('instance_id');
            $table->unsignedInteger('server_id')->default(1);
            $table->string('name', 128);
            $table->string('public_url', 255);
            $table->string('install_path', 255)->default('/usr/share/phpmyadmin');
            $table->string('db_host', 191)->default('127.0.0.1');
            $table->unsignedSmallInteger('db_port')->default(3306);
            $table->string('auth_type', 16)->default('signon');
            $table->string('sso_enabled', 1)->default('y');
            $table->unsignedSmallInteger('sso_token_ttl')->default(60);
            $table->string('sso_endpoint_path', 128)->default('/rivocp-signon.php');
            $table->text('blowfish_secret_encrypted')->nullable();
            $table->text('sso_secret_encrypted')->nullable();
            $table->string('allow_root_login', 1)->default('n');
            $table->string('allow_no_password', 1)->default('n');
            $table->string('force_ssl', 1)->default('y');
            $table->string('hide_system_databases', 1)->default('y');
            $table->text('ip_allowlist')->nullable();
            $table->unsignedSmallInteger('max_upload_mb')->default(128);
            $table->unsignedInteger('session_timeout_seconds')->default(1440);
            $table->string('active', 1)->default('y');
            $table->timestamps();
        });

        Schema::create('rivo_phpmyadmin_sso_tokens', function (Blueprint $table) {
            $table->increments('token_id');
            $table->unsignedInteger('instance_id');
            $table->unsignedInteger('database_id');
            $table->string('database_name', 128);
            $table->string('db_username', 128)->default('');
            $table->unsignedInteger('rivo_user_id');
            $table->unsignedInteger('sys_groupid')->default(0);
            $table->string('token_hash', 64)->unique();
            $table->string('ip_address', 64)->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('rivo_filemanager_instances', function (Blueprint $table) {
            $table->increments('instance_id');
            $table->unsignedInteger('server_id')->default(1);
            $table->string('name', 128);
            $table->string('public_url', 255);
            $table->string('install_path', 255)->default('/var/www/rivocp-filemanager');
            $table->string('filegator_version', 32)->default('8.0.0');
            $table->string('base_chroot_path', 255)->default('/var/www/clients');
            $table->string('sso_enabled', 1)->default('y');
            $table->unsignedSmallInteger('sso_token_ttl')->default(60);
            $table->string('sso_endpoint_path', 128)->default('/?r=/rivocp-sso');
            $table->text('sso_secret_encrypted')->nullable();
            $table->string('allow_upload', 1)->default('y');
            $table->string('allow_download', 1)->default('y');
            $table->string('allow_archive', 1)->default('y');
            $table->string('allow_chmod', 1)->default('n');
            $table->unsignedSmallInteger('max_upload_mb')->default(256);
            $table->string('blocked_extensions', 255)->default('exe,bat,cmd,com,msi,scr');
            $table->text('ip_allowlist')->nullable();
            $table->string('force_ssl', 1)->default('y');
            $table->string('active', 1)->default('y');
            $table->timestamps();
        });

        Schema::create('rivo_filemanager_sso_tokens', function (Blueprint $table) {
            $table->increments('token_id');
            $table->unsignedInteger('instance_id');
            $table->unsignedInteger('domain_id');
            $table->string('domain', 255);
            $table->string('chroot_path', 255);
            $table->string('system_user', 64)->default('');
            $table->unsignedInteger('rivo_user_id');
            $table->unsignedInteger('sys_groupid')->default(0);
            $table->string('token_hash', 64)->unique();
            $table->string('ip_address', 64)->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('web_database', function (Blueprint $table) {
            $table->increments('database_id');
            $table->unsignedInteger('sys_userid')->default(1);
            $table->unsignedInteger('sys_groupid')->default(1);
            $table->unsignedInteger('server_id')->default(1);
            $table->string('type', 16)->default('mysql');
            $table->string('database_name', 64);
            $table->string('database_user', 64)->default('');
            $table->string('active', 1)->default('y');
        });

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->unsignedInteger('sys_userid')->default(1);
            $table->unsignedInteger('sys_groupid')->default(1);
            $table->unsignedInteger('server_id')->default(1);
            $table->string('domain', 255);
            $table->string('document_root', 255)->default('');
            $table->string('system_user', 64)->default('');
            $table->string('type', 32)->default('vhost');
            $table->string('active', 1)->default('y');
        });
    }

    public function test_extension_store_rbac_and_live_module_toggle(): void
    {
        $registry = app(ModuleRegistry::class);
        $this->assertNotNull($registry->get('phpmyadmin'));
        $this->assertNotNull($registry->get('filemanager'));

        $client = new RivoUser();
        $client->forceFill(['username' => 'client1', 'typ' => 'user', 'active' => 1, 'default_group' => 10, 'groups' => '10'])->save();
        Sanctum::actingAs($client);

        $this->getJson('/api/v1/extensions')->assertForbidden();
        $this->postJson('/api/v1/extensions/phpmyadmin/disable')->assertForbidden();

        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1, 'default_group' => 1, 'groups' => '1'])->save();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/extensions')
            ->assertOk()
            ->assertJsonFragment(['id' => 'phpmyadmin'])
            ->assertJsonFragment(['id' => 'filemanager'])
            ->assertJsonFragment(['id' => 'addon-borgbackup']);

        $this->postJson('/api/v1/extensions/phpmyadmin/disable')->assertOk()->assertJsonPath('data.status', 'disabled');
        $this->assertFalse($registry->isEnabled('phpmyadmin'));

        $this->postJson('/api/v1/extensions/phpmyadmin/install')->assertOk()->assertJsonPath('data.status', 'installed');
        $this->assertTrue($registry->isEnabled('phpmyadmin'));
    }

    public function test_phpmyadmin_instance_hardening_and_tenant_scoped_sso(): void
    {
        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1, 'default_group' => 1, 'groups' => '1'])->save();
        $clientA = new RivoUser();
        $clientA->forceFill(['username' => 'clientA', 'typ' => 'user', 'active' => 1, 'default_group' => 10, 'groups' => '10'])->save();
        $clientB = new RivoUser();
        $clientB->forceFill(['username' => 'clientB', 'typ' => 'user', 'active' => 1, 'default_group' => 20, 'groups' => '20'])->save();

        // Client cannot manage phpMyAdmin instances
        Sanctum::actingAs($clientA);
        $this->postJson('/api/v1/phpmyadmin/instances', [
            'name' => 'Unauthorized',
            'public_url' => 'https://pma.example.com',
        ])->assertForbidden();

        // Admin creates hardened instance (secrets encrypted & hidden from JSON)
        Sanctum::actingAs($admin);
        $createRes = $this->postJson('/api/v1/phpmyadmin/instances', [
            'name' => 'Primary phpMyAdmin',
            'public_url' => 'https://pma.rivocp.test',
            'ip_allowlist' => "10.0.0.0/8\n192.168.1.0/24",
        ])->assertCreated();

        $createRes->assertJsonMissingPath('data.blowfish_secret_encrypted')
            ->assertJsonMissingPath('data.sso_secret_encrypted');

        $instanceId = (int) $createRes->json('data.instance_id');
        $instance = PhpMyAdminInstance::query()->findOrFail($instanceId);
        $this->assertNotEmpty($instance->getBlowfishSecret());
        $this->assertNotEmpty($instance->getSsoSecret());

        // Generated hardened config & signon bridge
        $cfgRes = $this->getJson("/api/v1/phpmyadmin/instances/{$instanceId}/config")->assertOk();
        $this->assertStringContainsString("AllowRoot'] = false", $cfgRes->json('data.config_inc_php'));
        $this->assertStringContainsString("ForceSSL'] = true", $cfgRes->json('data.config_inc_php'));
        $this->assertStringContainsString("hash_hmac('sha256'", $cfgRes->json('data.rivocp_signon_php'));
        $this->assertStringContainsString('allow 10.0.0.0/8;', $cfgRes->json('data.nginx_snippet'));

        // Seed Client A's database
        $dbAId = DB::table('web_database')->insertGetId([
            'sys_userid' => $clientA->userid,
            'sys_groupid' => 10,
            'server_id' => 1,
            'database_name' => 'c10_shop',
            'database_user' => 'c10_shop_u',
            'active' => 'y',
        ]);

        // Client A can launch 1-click SSO for their own DB
        Sanctum::actingAs($clientA);
        $ssoRes = $this->postJson("/api/v1/phpmyadmin/sso/launch/{$dbAId}")->assertOk();
        $this->assertStringStartsWith('https://pma.rivocp.test/rivocp-signon.php?p=', $ssoRes->json('data.launch_url'));
        $this->assertSame(1, PhpMyAdminSsoToken::query()->count());

        // Client B CANNOT launch SSO for Client A's DB (strict tenant scoping!)
        Sanctum::actingAs($clientB);
        $this->postJson("/api/v1/phpmyadmin/sso/launch/{$dbAId}")->assertNotFound();
    }

    public function test_filegator_v8_module_hardening_chroot_and_tenant_sso(): void
    {
        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1, 'default_group' => 1, 'groups' => '1'])->save();
        $clientA = new RivoUser();
        $clientA->forceFill(['username' => 'clientA', 'typ' => 'user', 'active' => 1, 'default_group' => 10, 'groups' => '10'])->save();
        $clientB = new RivoUser();
        $clientB->forceFill(['username' => 'clientB', 'typ' => 'user', 'active' => 1, 'default_group' => 20, 'groups' => '20'])->save();

        Sanctum::actingAs($admin);
        $createRes = $this->postJson('/api/v1/filemanager/instances', [
            'name' => 'Primary FileGator v8',
            'public_url' => 'https://files.rivocp.test',
            'filegator_version' => '8.0.0',
            'base_chroot_path' => '/var/www/clients',
        ])->assertCreated();

        $createRes->assertJsonMissingPath('data.sso_secret_encrypted');
        $instanceId = (int) $createRes->json('data.instance_id');
        $instance = FileManagerInstance::query()->findOrFail($instanceId);
        $this->assertNotEmpty($instance->getSsoSecret());

        $cfgRes = $this->getJson("/api/v1/filemanager/instances/{$instanceId}/config")->assertOk();
        $this->assertStringContainsString('RivoCpSsoAdapter', $cfgRes->json('data.configuration_php'));
        $this->assertStringContainsString('--branch v8 https://github.com/filegator/filegator.git', $cfgRes->json('data.install_script'));
        $this->assertStringContainsString("hash_hmac('sha256'", $cfgRes->json('data.rivocp_sso_adapter_php'));

        $domainAId = DB::table('web_domain')->insertGetId([
            'sys_userid' => $clientA->userid,
            'sys_groupid' => 10,
            'server_id' => 1,
            'domain' => 'shop.example.com',
            'document_root' => '/var/www/clients/client10/web1',
            'system_user' => 'web1',
            'type' => 'vhost',
            'active' => 'y',
        ]);

        // Client A can launch FileGator v8 SSO locked to their website's chroot
        Sanctum::actingAs($clientA);
        $ssoRes = $this->postJson("/api/v1/filemanager/sso/launch/{$domainAId}")->assertOk();
        $this->assertStringStartsWith('https://files.rivocp.test/?r=/rivocp-sso&p=', $ssoRes->json('data.launch_url'));
        $this->assertSame('/var/www/clients/client10/web1', $ssoRes->json('data.chroot_path'));
        $this->assertSame(1, FileManagerSsoToken::query()->count());

        // Client B CANNOT launch FileGator v8 SSO for Client A's website
        Sanctum::actingAs($clientB);
        $this->postJson("/api/v1/filemanager/sso/launch/{$domainAId}")->assertNotFound();

        // Path-traversal outside base_chroot_path is strictly rejected (422)
        $badDomainId = DB::table('web_domain')->insertGetId([
            'sys_userid' => $admin->userid,
            'sys_groupid' => 1,
            'server_id' => 1,
            'domain' => 'evil.example.com',
            'document_root' => '/etc/passwd',
            'system_user' => 'root',
            'type' => 'vhost',
            'active' => 'y',
        ]);
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/filemanager/sso/launch/{$badDomainId}")->assertStatus(422);
    }

    public function test_remote_registry_sync_loads_themes_and_validates_https_and_sha256(): void
    {
        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1, 'default_group' => 1, 'groups' => '1'])->save();
        Sanctum::actingAs($admin);

        Http::fake([
            'https://raw.githubusercontent.com/RivoCP/registry/main/registry.json' => Http::response([
                'schema_version' => '1.0',
                'extensions' => [
                    [
                        'id' => 'theme-rivocp-midnight',
                        'name' => 'RivoCP Midnight Cyan Theme',
                        'type' => 'theme',
                        'category' => 'Themes',
                        'version' => '1.0.0',
                        'official' => true,
                        'repository' => 'https://github.com/RivoCP/registry',
                        'summary' => 'Official deep midnight theme.',
                        'capabilities' => ['web_server'],
                        'theme_colors' => ['primary' => '#38bdf8', 'accent' => '#10b981', 'surface' => '#070d19'],
                        'default_enabled' => false,
                    ],
                    [
                        // Must be rejected: download_url without valid 64-hex sha256
                        'id' => 'unsafe-unverified-plugin',
                        'name' => 'Unsafe Plugin',
                        'type' => 'module',
                        'category' => 'Community',
                        'version' => '1.0.0',
                        'repository' => 'https://github.com/example/unsafe',
                        'download_url' => 'https://github.com/example/unsafe/releases/download/v1.0.0/pkg.zip',
                        'sha256' => 'invalid-checksum',
                        'summary' => 'Should be ignored by security validator.',
                    ],
                ],
            ], 200),
        ]);

        $syncRes = $this->postJson('/api/v1/extensions/sync')->assertOk();
        $syncRes->assertJsonPath('synced', true)
            ->assertJsonFragment(['id' => 'theme-rivocp-midnight', 'type' => 'theme'])
            ->assertJsonMissing(['id' => 'unsafe-unverified-plugin']);

        // Admin can install a synced remote theme cleanly
        $this->postJson('/api/v1/extensions/theme-rivocp-midnight/install')
            ->assertOk()
            ->assertJsonPath('data.status', 'installed');
    }
}
