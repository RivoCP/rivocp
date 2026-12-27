<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use App\Services\ModuleRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModuleAndOpenApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('server', function (Blueprint $table) {
            $table->increments('server_id');
            $table->string('server_name', 255);
            $table->integer('active')->default(1);
            $table->integer('mirror_server_id')->default(0);
            $table->integer('web_server')->default(0);
            $table->integer('mail_server')->default(0);
            $table->integer('dns_server')->default(0);
            $table->integer('file_server')->default(0);
            $table->integer('db_server')->default(0);
            $table->integer('firewall_server')->default(0);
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
    }

    public function test_modules_and_multi_server_capability_routing(): void
    {
        DB::table('server')->insert([
            ['server_name' => 'web1.rivocp.test', 'active' => 1, 'web_server' => 1, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0],
            ['server_name' => 'ftp1.rivocp.test', 'active' => 1, 'web_server' => 0, 'file_server' => 1, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 0],
            ['server_name' => 'db1.rivocp.test', 'active' => 1, 'web_server' => 0, 'file_server' => 0, 'db_server' => 1, 'mail_server' => 0, 'dns_server' => 0],
            ['server_name' => 'mail1.rivocp.test', 'active' => 1, 'web_server' => 0, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 1, 'dns_server' => 0],
            ['server_name' => 'dns1.rivocp.test', 'active' => 1, 'web_server' => 0, 'file_server' => 0, 'db_server' => 0, 'mail_server' => 0, 'dns_server' => 1],
        ]);

        $registry = app(ModuleRegistry::class);

        $this->assertSame(['web', 'ftp', 'database', 'mail', 'dns', 'certificates', 'crowdsec', 'phpmyadmin', 'filemanager', 'docker', 'github', 'nodejs', 'python', 'notifications', 'backups', 'mcp'], $registry->all()->keys()->all());
        $this->assertSame(['web1.rivocp.test'], array_values($registry->serverOptionsForModule('web')));
        $this->assertSame(['web1.rivocp.test', 'ftp1.rivocp.test'], array_values($registry->serverOptionsForModule('ftp')));
        $this->assertSame(['db1.rivocp.test'], array_values($registry->serverOptionsForModule('database')));
        $this->assertSame(['mail1.rivocp.test'], array_values($registry->serverOptionsForModule('mail')));
        $this->assertSame(['dns1.rivocp.test'], array_values($registry->serverOptionsForModule('dns')));
        $this->assertSame(['web1.rivocp.test', 'ftp1.rivocp.test', 'mail1.rivocp.test'], array_values($registry->serverOptionsForModule('certificates')));

        // Verify authenticated OpenAPI v1/modules endpoint
        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/modules')
            ->assertOk()
            ->assertJsonCount(16, 'data');

        // Verify Scramble OpenAPI 3.1 JSON spec generation
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertSame('RivoCP OpenAPI', $spec['info']['title']);
        $this->assertArrayHasKey('/v1/auth/token', $spec['paths']);
        $this->assertArrayHasKey('/v1/auth/me', $spec['paths']);
        $this->assertArrayHasKey('/v1/clients', $spec['paths']);
        $this->assertArrayHasKey('/v1/monitor/datalog', $spec['paths']);
        $this->assertArrayHasKey('/v1/modules', $spec['paths']);
        $this->assertArrayHasKey('/v1/servers', $spec['paths']);
        $this->assertArrayHasKey('/v1/web/domains', $spec['paths']);
        $this->assertArrayHasKey('/v1/web/shell-users', $spec['paths']);
        $this->assertArrayHasKey('/v1/web/cron-jobs', $spec['paths']);
        $this->assertArrayHasKey('/v1/ftp/users', $spec['paths']);
        $this->assertArrayHasKey('/v1/database/databases', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/domains', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/forwardings', $spec['paths']);
        $this->assertArrayHasKey('/v1/mail/spamfilter-policies', $spec['paths']);
        $this->assertArrayHasKey('/v1/dns/zones', $spec['paths']);
    }
}
