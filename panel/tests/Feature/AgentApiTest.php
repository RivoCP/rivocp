<?php

namespace Tests\Feature;

use App\Models\RivoUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgentApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_user', function (Blueprint $t) {
            $t->increments('userid');
            $t->string('username', 64);
            $t->string('passwort', 255)->default('');
            $t->string('typ', 16)->default('user');
            $t->integer('active')->default(1);
            $t->integer('default_group')->default(1);
            $t->string('groups', 255)->default('1');
            $t->string('language', 8)->default('en');
        });

        Schema::create('server', function (Blueprint $t) {
            $t->increments('server_id');
            $t->string('server_name', 255);
            $t->integer('mirror_server_id')->default(0);
            $t->integer('updated')->default(0);
            $t->integer('active')->default(1);
        });

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 16);
            $t->longText('data')->nullable();
            $t->integer('tstamp')->default(0);
        });

        Schema::create('sys_log', function (Blueprint $t) {
            $t->increments('syslog_id');
            $t->unsignedInteger('server_id')->default(1);
            $t->unsignedInteger('datalog_id')->default(0);
            $t->integer('loglevel')->default(0);
            $t->integer('tstamp')->default(0);
            $t->text('message');
        });

        Schema::create('monitor_data', function (Blueprint $t) {
            $t->unsignedInteger('server_id')->default(1);
            $t->string('type', 64);
            $t->integer('created')->default(0);
            $t->longText('data')->nullable();
            $t->string('state', 16)->default('ok');
        });
    }

    public function test_agent_api_enforces_admin_rbac_and_handles_jobs_ack_and_monitor(): void
    {
        DB::table('server')->insert(['server_id' => 1, 'server_name' => 'node1.drloki.fun', 'updated' => 0, 'active' => 1]);
        DB::table('sys_datalog')->insert([
            'datalog_id' => 42,
            'server_id' => 1,
            'dbtable' => 'web_domain',
            'dbidx' => 'domain_id:1',
            'action' => 'u',
            'data' => serialize(['old' => ['domain' => 'drloki.fun'], 'new' => ['domain' => 'drloki.fun', 'active' => 'y']]),
            'tstamp' => time(),
        ]);

        // Non-admin client is strictly forbidden
        $client = new RivoUser();
        $client->forceFill(['username' => 'client1', 'typ' => 'user', 'active' => 1])->save();
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/agent/jobs?server_id=1')->assertForbidden();

        // Admin / Agent token can poll decoded JSON jobs, ack, and ingest monitor telemetry
        $admin = new RivoUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/agent/jobs?server_id=1')
            ->assertOk()
            ->assertJsonPath('jobs.0.datalog_id', 42)
            ->assertJsonPath('jobs.0.dbtable', 'web_domain')
            ->assertJsonPath('jobs.0.new.domain', 'drloki.fun');

        $this->postJson('/api/v1/agent/jobs/42/ack', [
            'server_id' => 1,
            'status' => 'ok',
            'message' => 'Configured drloki.fun vhost',
        ])->assertOk()->assertJsonPath('acknowledged', true);

        $this->assertSame(42, (int) DB::table('server')->where('server_id', 1)->value('updated'));
        $this->assertSame(1, DB::table('sys_log')->count());

        $this->postJson('/api/v1/agent/monitor', [
            'server_id' => 1,
            'load_1' => 0.35,
            'load_5' => 0.25,
            'load_15' => 0.15,
            'os_name' => 'Debian GNU/Linux',
            'os_version' => '13',
            'mem_total_bytes' => 16 * 1024 * 1024 * 1024,
            'mem_available_bytes' => 12 * 1024 * 1024 * 1024,
            'services' => ['webserver' => 1, 'smtp_server' => 1, 'mysql_server' => 1],
        ])->assertOk()->assertJsonPath('ingested', true);

        $this->assertGreaterThanOrEqual(4, DB::table('monitor_data')->where('server_id', 1)->count());
    }
}
